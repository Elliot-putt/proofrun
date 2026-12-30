import { createHash, timingSafeEqual } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { readFile } from 'node:fs/promises';
import { createRequire } from 'node:module';
import { createServer } from 'node:http';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { parseFixRequest, parseRunRequest } from './request.js';
import { FixRun } from './fix.js';
import { Run } from './run.js';

const MAX_BODY_BYTES = 1024 * 1024;
const ID = /^[A-Za-z0-9_-]{1,64}$/;
const ROUTE = /^\/runs\/([^/]+)(?:\/screenshots\/([^/]+)|\/(transcript))?$/;
const { version } = JSON.parse(readFileSync(new URL('../package.json', import.meta.url), 'utf8'));

function defaultOpencodeBin() {
    const require = createRequire(import.meta.url);

    return path.join(path.dirname(require.resolve('opencode-ai/package.json')), 'bin', 'opencode.exe');
}

function send(response, status, body) {
    response.writeHead(status, { 'content-type': 'application/json' });
    response.end(JSON.stringify(body));
}

function digest(value) {
    return createHash('sha256').update(value).digest();
}

async function readBody(request) {
    const chunks = [];
    let size = 0;

    for await (const chunk of request) {
        size += chunk.length;

        if (size > MAX_BODY_BYTES) {
            return null;
        }

        chunks.push(chunk);
    }

    return Buffer.concat(chunks).toString('utf8');
}

export function createRunner({
    secret,
    runsDir = process.env.RUNS_DIR || path.join(tmpdir(), 'proofrun-runs'),
    opencodeBin = process.env.OPENCODE_BIN || defaultOpencodeBin(),
    archiveOrigin = 'https://api.github.com',
}) {
    const runs = new Map();
    const expected = digest(`Bearer ${secret}`);

    async function handle(request, response) {
        const { pathname, searchParams } = new URL(request.url, 'http://runner');

        if (request.method === 'GET' && pathname === '/health') {
            return send(response, 200, { ok: true, version });
        }

        if (!timingSafeEqual(digest(request.headers.authorization ?? ''), expected)) {
            return send(response, 401, { error: 'Unauthorized' });
        }

        const [, id, screenshot, transcript] = ROUTE.exec(pathname) ?? [];

        if (!id || !ID.test(id)) {
            return send(response, 404, { error: 'Not found' });
        }

        if (transcript !== undefined) {
            const found = runs.get(id);

            if (request.method !== 'GET' || !found) {
                return send(response, 404, { error: 'Not found' });
            }

            const after = Number(searchParams.get('after')) || 0;

            return send(response, 200, { events: found.events.filter((event) => event.seq > after) });
        }

        if (screenshot !== undefined) {
            const files = await runs.get(id)?.screenshots();
            let file;

            try {
                file = files?.get(decodeURIComponent(screenshot));
            } catch {}

            if (request.method !== 'GET' || !file) {
                return send(response, 404, { error: 'Not found' });
            }

            const image = await readFile(file);

            response.writeHead(200, { 'content-type': 'image/png', 'content-length': image.length });

            return response.end(image);
        }

        if (request.method === 'POST') {
            const raw = await readBody(request);

            if (raw === null) {
                return send(response, 413, { error: 'Body too large' });
            }

            let body;

            try {
                body = JSON.parse(raw);
            } catch {
                return send(response, 422, { error: 'Body must be JSON' });
            }

            const fixing = body?.kind === 'fix';
            const { run, error } = fixing ? parseFixRequest(body, archiveOrigin) : parseRunRequest(body);

            if (error) {
                return send(response, 422, { error });
            }

            if (runs.has(id)) {
                return send(response, 409, { error: 'Run already exists' });
            }

            runs.set(id, new (fixing ? FixRun : Run)(id, run, { runsDir, opencodeBin }));

            return send(response, 202, { id, status: 'running' });
        }

        const run = runs.get(id);

        if (!run) {
            return send(response, 404, { error: 'Not found' });
        }

        if (request.method === 'GET') {
            return send(response, 200, await run.snapshot());
        }

        if (request.method === 'DELETE') {
            await run.destroy();
            runs.delete(id);

            return send(response, 200, { id, deleted: true });
        }

        return send(response, 404, { error: 'Not found' });
    }

    const server = createServer((request, response) => {
        handle(request, response).catch((error) => {
            console.error(error.message);

            if (!response.headersSent) {
                send(response, 500, { error: 'Internal error' });
            }
        });
    });

    return {
        server,
        version,
        async close() {
            server.close();
            await Promise.all([...runs.values()].map((run) => run.destroy()));
        },
    };
}
