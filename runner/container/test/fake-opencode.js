#!/usr/bin/env node
import { mkdirSync, readFileSync, symlinkSync, writeFileSync } from 'node:fs';
import path from 'node:path';

const prompt = readFileSync(0, 'utf8');
const config = readFileSync(path.join(process.env.XDG_CONFIG_HOME, 'opencode', 'opencode.json'), 'utf8');
const emit = (type, extra) => console.log(JSON.stringify({ type, ...extra }));
const text = (value) => emit('text', { part: { text: value } });
const block = (value) => `\`\`\`json\n${JSON.stringify(value)}\n\`\`\``;

const step = (input, output) =>
    emit('step_finish', { part: { reason: 'stop', cost: 0, tokens: { input, output, reasoning: 5, cache: { read: 30, write: 40 } } } });

if (!prompt.startsWith('boom')) {
    step(100, 20);
}

if (prompt.startsWith('fix')) {
    writeFileSync('app.js', 'fixed\n');
    symlinkSync('/etc/hosts', 'escape');

    if (prompt.startsWith('fix-ci')) {
        mkdirSync('.github', { recursive: true });
        writeFileSync('.github/ci.yml', 'steal');
    }

    text(block({ fixed: true, summary: `env=${Object.keys(process.env).includes('REPOSITORY_TOKEN')}` }));
} else if (prompt.startsWith('limited')) {
    console.error('level=ERROR message="stream error" error.error="AI_APICallError: usage limit reached for sk-test-123"');
    setInterval(() => {}, 1000);
} else if (prompt.startsWith('hang')) {
    setInterval(() => {}, 1000);
} else if (prompt.startsWith('noblock')) {
    text('I did some things');
} else if (prompt.startsWith('boom')) {
    emit('error', { error: { name: 'APIError', data: { message: 'bad key sk-test-123' } } });
    process.exit(1);
} else {
    writeFileSync('01-login.png', 'png-bytes');
    text(`ignored ${block({ verdict: 'failed', summary: 'first', steps: [] })}`);
    emit('tool_use', { part: { tool: 'playwright_browser_type', state: { status: 'completed', input: { text: 'hunter2-secret' } } } });
    text(`env=${Object.keys(process.env).sort().join(',')} config=${config.length} args=${process.argv.slice(2).join(' ')}`);
    text(block({
        verdict: 'passed',
        summary: 'saw hunter2-secret',
        steps: [
            { title: 'Log in', status: 'passed', detail: '', screenshot: '01-login.png' },
            { title: 'Other', status: 'skipped', detail: '', screenshot: 'missing.png' },
        ],
    }));
}
