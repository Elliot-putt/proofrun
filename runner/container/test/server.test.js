import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { createServer } from 'node:http';
import { mkdir, mkdtemp, readFile, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { after, before, test } from 'node:test';
import { fileURLToPath } from 'node:url';
import { buildConfig } from '../src/opencode.js';
import { createRedactor } from '../src/redact.js';
import { parseRunRequest, quoteDotenv } from '../src/request.js';
import { extractResult } from '../src/result.js';
import { createRunner } from '../src/server.js';

const secret = 'test-secret';
let runner;
let base;
let runsDir;
let archives;
let archiveOrigin;

before(async () => {
    process.env.RUNNER_SECRET = secret;
    runsDir = await mkdtemp(path.join(tmpdir(), 'runner-test-'));
    const source = path.join(runsDir, 'source', 'repo-abc');

    await mkdir(source, { recursive: true });
    await writeFile(path.join(source, 'app.js'), 'broken\n');
    execFileSync('tar', ['-czf', path.join(runsDir, 'repo.tar.gz'), '-C', path.dirname(source), 'repo-abc']);

    const archive = await readFile(path.join(runsDir, 'repo.tar.gz'));

    archives = createServer((request, response) => {
        response.writeHead(request.headers.authorization === 'Bearer ghs_read' ? 200 : 401);
        response.end(archive);
    });
    await new Promise((resolve) => archives.listen(0, '127.0.0.1', resolve));
    archiveOrigin = `http://127.0.0.1:${archives.address().port}`;
    runner = createRunner({
        archiveOrigin,
        secret,
        runsDir,
        opencodeBin: fileURLToPath(new URL('./fake-opencode.js', import.meta.url)),
    });
    await new Promise((resolve) => runner.server.listen(0, '127.0.0.1', resolve));
    base = `http://127.0.0.1:${runner.server.address().port}`;
});

after(async () => {
    await runner.close();
    archives.close();
    await rm(runsDir, { recursive: true, force: true });
});

const call = (method, url, body, token = secret) => fetch(`${base}${url}`, {
    method,
    headers: { authorization: `Bearer ${token}` },
    body: body ? JSON.stringify(body) : undefined,
});

const payload = (prompt, extra = {}) => ({
    prompt,
    model: 'anthropic/claude-test',
    env: { ANTHROPIC_API_KEY: 'sk-test-123', NODE_OPTIONS: '--inspect' },
    secrets: { ADMIN_PASSWORD: 'hunter2-secret' },
    startUrl: 'https://example.test/login',
    timeoutSeconds: 60,
    ...extra,
});

async function settle(id) {
    for (let attempt = 0; attempt < 200; attempt++) {
        const body = await (await call('GET', `/runs/${id}`)).json();

        if (body.status !== 'running') {
            return body;
        }

        await new Promise((resolve) => setTimeout(resolve, 50));
    }

    throw new Error('Run did not settle');
}

test('health needs no auth and other routes do', async () => {
    const health = await fetch(`${base}/health`);

    assert.equal(health.status, 200);
    assert.equal((await health.json()).ok, true);
    assert.equal((await call('GET', '/runs/a', null, 'wrong')).status, 401);
    assert.equal((await fetch(`${base}/runs/a`)).status, 401);
});

test('unknown and invalid ids are 404', async () => {
    assert.equal((await call('GET', '/runs/nope')).status, 404);
    assert.equal((await call('DELETE', '/runs/nope')).status, 404);
    assert.equal((await call('POST', `/runs/${'x'.repeat(65)}`, payload('ok'))).status, 404);
    assert.equal((await call('GET', '/runs/nope/screenshots/a.png')).status, 404);
});

test('a run finishes with a redacted log, last result block and screenshots', async () => {
    const started = await call('POST', '/runs/ok', payload('ok'));

    assert.equal(started.status, 202);
    assert.deepEqual(await started.json(), { id: 'ok', status: 'running' });
    assert.equal((await call('POST', '/runs/ok', payload('ok'))).status, 409);

    const body = await settle('ok');
    const serialised = JSON.stringify(body);

    assert.equal(body.status, 'finished');
    assert.equal(body.error, null);
    assert.deepEqual(body.usage, [{ input: 100, output: 20, reasoning: 5, cacheRead: 30, cacheWrite: 40, cost: 0 }]);
    assert.equal(body.result.verdict, 'passed');
    assert.equal(body.result.summary, 'saw <secret>ADMIN_PASSWORD</secret>');
    assert.equal(body.result.steps[0].screenshot, '01-login.png');
    assert.equal(body.result.steps[1].screenshot, null);
    assert.deepEqual(body.screenshots, ['01-login.png']);
    assert.ok(!serialised.includes('hunter2-secret'));
    assert.ok(serialised.includes('ANTHROPIC_API_KEY'));
    assert.ok(!serialised.includes('RUNNER_SECRET'));
    assert.ok(!serialised.includes('NODE_OPTIONS'));

    const image = await call('GET', '/runs/ok/screenshots/01-login.png');

    assert.equal(image.headers.get('content-type'), 'image/png');
    assert.equal(await image.text(), 'png-bytes');
    assert.equal((await call('GET', '/runs/ok/screenshots/..%2Fprivate%2Fsecrets.env')).status, 404);
    assert.equal((await call('DELETE', '/runs/ok')).status, 200);
    assert.equal((await call('GET', '/runs/ok')).status, 404);
});

test('a missing result block errors the run', async () => {
    await call('POST', '/runs/noblock', payload('noblock'));

    const body = await settle('noblock');

    assert.equal(body.status, 'errored');
    assert.match(body.error, /json result block/);
});

test('provider errors are surfaced and redacted', async () => {
    await call('POST', '/runs/boom', payload('boom'));

    const body = await settle('boom');

    assert.equal(body.status, 'errored');
    assert.match(body.error, /bad key <secret>ANTHROPIC_API_KEY<\/secret>/);
});

test('a run is killed at its timeout', async () => {
    await call('POST', '/runs/slow', payload('hang', { timeoutSeconds: 1 }));

    const body = await settle('slow');

    assert.equal(body.status, 'errored');
    assert.match(body.error, /timed out/);
    assert.equal(body.usage.length, 1);
});

test('a silently retrying provider error is reported', async () => {
    await call('POST', '/runs/limited', payload('limited', { timeoutSeconds: 1 }));

    const body = await settle('limited');

    assert.match(body.error, /timed out.*usage limit reached for <secret>ANTHROPIC_API_KEY<\/secret>/);
    assert.equal(body.log.filter((entry) => entry.text.includes('usage limit')).length, 2);
});

test('delete kills a running run', async () => {
    await call('POST', '/runs/gone', payload('hang'));

    assert.equal((await call('DELETE', '/runs/gone')).status, 200);
    assert.equal((await call('GET', '/runs/gone')).status, 404);
});

test('invalid requests are rejected', () => {
    assert.ok(parseRunRequest(payload('')).error);
    assert.ok(parseRunRequest(payload('x', { model: '--help' })).error);
    assert.ok(parseRunRequest(payload('x', { model: 'unknown/model' })).error);
    assert.ok(parseRunRequest(payload('x', { startUrl: 'file:///etc/passwd' })).error);
    assert.ok(parseRunRequest(payload('x', { secrets: { 'bad name': 'v' } })).error);
    assert.ok(parseRunRequest(payload('x', { timeoutSeconds: 99999 })).error);
    assert.ok(parseRunRequest(payload('x', { env: [], secrets: [] })).run);
});

test('only browser tools are permitted', () => {
    const { run } = parseRunRequest(payload('x'));
    const config = buildConfig(run, { workDir: '/w', secretsFile: '/s' });
    const allowed = Object.entries(config.permission).filter(([, action]) => action === 'allow');

    assert.equal(Object.keys(config.permission)[0], '*');
    assert.equal(config.permission['*'], 'deny');
    assert.ok(allowed.every(([name]) => name.startsWith('playwright_browser_')));
    assert.equal(config.permission.playwright_browser_run_code_unsafe, undefined);
    assert.equal(config.permission.playwright_browser_evaluate, undefined);
    assert.equal(config.permission.playwright_browser_file_upload, undefined);
    assert.ok(!JSON.stringify(config).includes('hunter2-secret'));
});

test('helpers', () => {
    assert.equal(quoteDotenv("a'b"), "`a'b`");
    assert.equal(quoteDotenv('\'"`'), null);
    assert.equal(createRedactor({ P: 'a b&c' })('q=a+b%26c a%20b%26c'), 'q=<secret>P</secret> <secret>P</secret>');
    assert.ok(extractResult('```json\n{"verdict":"nope"}\n```').error);
    assert.ok(extractResult('```json\nnot json\n```').error);
});

test('the transcript records the whole conversation with secrets removed', async () => {
    await call('POST', '/runs/talk', payload('ok', { systemPrompt: 'You are a tester' }));
    await settle('talk');

    const { events } = await (await call('GET', '/runs/talk/transcript')).json();

    assert.deepEqual(events.slice(0, 2).map((event) => event.kind), ['system', 'prompt']);
    assert.ok(events.some((event) => event.kind === 'tool' && event.tool === 'playwright_browser_type'));
    assert.ok(!JSON.stringify(events).includes('hunter2-secret'));

    const rest = await (await call('GET', `/runs/talk/transcript?after=${events.length - 1}`)).json();

    assert.equal(rest.events.length, 1);
});

const fix = (prompt, extra = {}) => ({
    kind: 'fix',
    prompt,
    systemPrompt: 'Fix the bug.',
    model: 'anthropic/claude-test',
    env: { ANTHROPIC_API_KEY: 'sk-test-123' },
    archiveUrl: `${archiveOrigin}/repo`,
    archiveToken: 'ghs_read',
    timeoutSeconds: 60,
    ...extra,
});

test('a fix returns only the files the model changed, without the repository token', async () => {
    assert.equal((await call('POST', '/runs/fix-1', fix('fix'))).status, 202);

    const body = await settle('fix-1');

    assert.equal(body.status, 'finished', body.error);
    assert.deepEqual(body.changes, [{ path: 'app.js', content: 'fixed\n' }]);
    assert.deepEqual(body.result, { fixed: true, summary: 'env=false' });
});

test('a fix that touches CI config is refused', async () => {
    await call('POST', '/runs/fix-2', fix('fix-ci'));

    const body = await settle('fix-2');

    assert.equal(body.status, 'errored');
    assert.match(body.error, /never changes/);
    assert.deepEqual(body.changes, []);
});

test('a fix only downloads from GitHub', async () => {
    assert.equal((await call('POST', '/runs/fix-3', fix('fix', { archiveUrl: 'https://evil.example/repo' }))).status, 422);
});
