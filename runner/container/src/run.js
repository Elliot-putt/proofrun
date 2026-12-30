import { spawn } from 'node:child_process';
import { mkdir, readdir, readFile, rm, writeFile } from 'node:fs/promises';
import path from 'node:path';
import readline from 'node:readline';
import { buildConfig } from './opencode.js';
import { startProxy } from './proxy.js';
import { createRedactor } from './redact.js';
import { quoteDotenv } from './request.js';
import { extractResult } from './result.js';

const MAX_LOG_ENTRIES = 1000;
const MAX_LOG_TEXT = 4000;
const KILL_GRACE_MS = 5000;
const MAX_EVENTS = 3000;
const MAX_EVENT_TEXT = 20000;
const SCREENSHOT_NAME = /^[A-Za-z0-9._ -]+\.png$/;

export class Run {
    constructor(id, request, options) {
        const { runsDir, opencodeBin } = options;

        this.options = options;
        this.id = id;
        this.request = request;
        this.dir = path.join(runsDir, id);
        this.workDir = path.join(this.dir, 'work');
        this.opencodeBin = opencodeBin;
        this.status = 'running';
        this.result = null;
        this.error = null;
        this.log = [];
        this.events = [];
        this.texts = [];
        this.usage = [];
        this.lastError = null;
        this.stderr = '';
        this.stopReason = null;
        this.child = null;
        this.redact = createRedactor({ ...request.env, ...request.secrets });
        this.record('system', { text: request.systemPrompt });
        this.record('prompt', { text: request.prompt });
        this.done = this.execute().catch((error) => this.fail(`Runner failed: ${error.message}`));
    }

    record(kind, data) {
        if (this.events.length >= MAX_EVENTS) {
            return;
        }

        const entry = { seq: this.events.length + 1, at: new Date().toISOString(), kind };

        for (const [key, value] of Object.entries(data)) {
            if (value === undefined || value === null || value === '') {
                continue;
            }

            if (typeof value === 'number') {
                entry[key] = value;

                continue;
            }

            const text = this.redact(typeof value === 'string' ? value : JSON.stringify(value, null, 2));

            entry[key] = text.length > MAX_EVENT_TEXT ? `${text.slice(0, MAX_EVENT_TEXT)}\n[cut short]` : text;
        }

        if (this.events.length === MAX_EVENTS - 1) {
            entry.kind = 'error';
            entry.text = 'The conversation was too long to record in full.';
        }

        this.events.push(entry);
    }

    addLog(type, text) {
        if (type === 'error') {
            this.record('error', { text });
        }

        if (this.log.length >= MAX_LOG_ENTRIES) {
            this.log.shift();
        }

        this.log.push({ at: new Date().toISOString(), type, text: this.redact(text).slice(0, MAX_LOG_TEXT) });
    }

    fail(message) {
        this.status = 'errored';
        this.error = this.redact(message).slice(0, MAX_LOG_TEXT);
        this.addLog('error', message);
    }

    async workspace() {
        const home = path.join(this.dir, 'home');
        const tmp = path.join(this.dir, 'tmp');
        const configDir = path.join(home, '.config', 'opencode');
        const secretsFile = path.join(this.dir, 'private', 'secrets.env');

        await rm(this.dir, { recursive: true, force: true });

        for (const dir of [this.workDir, tmp, configDir, path.dirname(secretsFile)]) {
            await mkdir(dir, { recursive: true, mode: 0o700 });
        }

        return { home, tmp, configDir, secretsFile };
    }

    environment({ home, tmp }) {
        const env = {
            PATH: process.env.PATH,
            LANG: 'C.UTF-8',
            HOME: home,
            TMPDIR: tmp,
            XDG_CONFIG_HOME: path.join(home, '.config'),
            XDG_DATA_HOME: path.join(home, '.local', 'share'),
            XDG_CACHE_HOME: path.join(home, '.cache'),
            XDG_STATE_HOME: path.join(home, '.local', 'state'),
            OPENCODE_DISABLE_AUTOUPDATE: 'true',
            OPENCODE_DISABLE_LSP_DOWNLOAD: 'true',
            OPENCODE_DISABLE_CLAUDE_CODE: 'true',
            OPENCODE_DISABLE_EXTERNAL_SKILLS: 'true',
            OPENCODE_DISABLE_PROJECT_CONFIG: 'true',
            ...this.request.env,
        };

        if (process.env.PLAYWRIGHT_BROWSERS_PATH) {
            env.PLAYWRIGHT_BROWSERS_PATH = process.env.PLAYWRIGHT_BROWSERS_PATH;
        }

        return env;
    }

    writeConfig(configDir, config) {
        return writeFile(path.join(configDir, 'opencode.json'), JSON.stringify(config, null, 2), { mode: 0o600 });
    }

    async prepare() {
        const directories = await this.workspace();
        const { configDir, secretsFile } = directories;
        const blocked = new Set();

        this.proxy = await startProxy(this.request.allowedHosts, (host) => {
            if (!blocked.has(host)) {
                blocked.add(host);
                this.addLog('error', `Blocked a browser request to ${host}, which is not an allowed host.`);
            }
        });

        const lines = Object.entries(this.request.secrets).map(([name, value]) => `${name}=${quoteDotenv(value)}`);

        await writeFile(secretsFile, `${lines.join('\n')}\n`, { mode: 0o600 });
        await this.writeConfig(configDir, buildConfig(this.request, { workDir: this.workDir, secretsFile, proxyPort: this.proxy.port }));

        return this.environment(directories);
    }

    async execute() {
        try {
            await this.drive();
        } finally {
            this.proxy?.close();
        }
    }

    async drive() {
        const env = await this.prepare();

        if (this.stopReason) {
            return this.finish(null);
        }

        const child = spawn(
            this.opencodeBin,
            ['run', '--thinking', '--print-logs', '--log-level', 'ERROR', '--format', 'json', '--model', this.request.model, '--agent', 'runner', '--title', this.id],
            { cwd: this.workDir, env, detached: true, stdio: ['pipe', 'pipe', 'pipe'] },
        );

        this.child = child;

        const closed = new Promise((resolve) => {
            child.on('error', (error) => {
                this.lastError = `Could not start opencode: ${error.message}`;
                resolve(null);
            });
            child.on('close', (code) => resolve(code));
        });

        child.stdin.on('error', () => {});
        child.stdin.end(this.request.prompt);
        readline.createInterface({ input: child.stderr }).on('line', (line) => this.handleStderr(line));
        readline.createInterface({ input: child.stdout }).on('line', (line) => this.handleLine(line));

        const timer = setTimeout(() => this.stop('timeout'), this.request.timeoutSeconds * 1000);
        const code = await closed;

        clearTimeout(timer);
        this.signal('SIGKILL');
        await this.killStragglers();

        await this.finish(code);
    }

    handleStderr(line) {
        this.stderr = `${this.stderr}${line}\n`.slice(-MAX_LOG_TEXT);

        const message = /level=ERROR .*?\berror(?:\.error)?="((?:[^"\\]|\\.)*)"/.exec(line)?.[1];

        if (message && message !== this.lastError) {
            this.lastError = message;
            this.addLog('error', message);
        }
    }

    handleLine(line) {
        let event;

        try {
            event = JSON.parse(line);
        } catch {
            return;
        }

        const part = event.part ?? {};

        if (event.type === 'text' && part.text) {
            this.texts.push(part.text);
            this.addLog('text', part.text);
            this.record('assistant', { text: part.text });
        } else if (event.type === 'reasoning' && part.text) {
            this.record('thinking', { text: part.text });
        } else if (event.type === 'step_finish') {
            this.usage.push({
                input: part.tokens?.input ?? 0,
                output: part.tokens?.output ?? 0,
                reasoning: part.tokens?.reasoning ?? 0,
                cacheRead: part.tokens?.cache?.read ?? 0,
                cacheWrite: part.tokens?.cache?.write ?? 0,
                cost: part.cost ?? 0,
            });
            this.record('usage', {
                text: part.reason,
                input: part.tokens?.input,
                output: part.tokens?.output,
                reasoning: part.tokens?.reasoning,
                cached: part.tokens?.cache?.read,
                cost: part.cost,
            });
        } else if (event.type === 'tool_use') {
            const state = part.state ?? {};
            const failure = state.status === 'error' ? ` failed: ${state.error}` : '';

            this.addLog('tool', `${part.tool} ${JSON.stringify(state.input ?? {})}${failure}`);
            this.record('tool', {
                tool: part.tool,
                status: state.status,
                input: state.input,
                output: state.status === 'error' ? state.error : state.output,
                ms: state.time?.end && state.time?.start ? state.time.end - state.time.start : null,
            });
        } else if (event.type === 'error') {
            this.lastError = event.error?.data?.message ?? event.error?.name ?? 'Unknown OpenCode error';
            this.addLog('error', this.lastError);
        }
    }

    finish(code) {
        if (this.stopReason === 'timeout') {
            const detail = this.lastError ?? this.stderr.trim().split('\n').at(-1);

            return this.fail(`Run timed out after ${this.request.timeoutSeconds} seconds${detail ? `: ${detail}` : ''}`);
        }

        if (this.stopReason) {
            return this.fail('Run was stopped');
        }

        return this.conclude(code);
    }

    conclude(code) {
        const { result, error } = extractResult(this.texts.join('\n'));

        if (result) {
            this.result = JSON.parse(this.redact(JSON.stringify(result)));

            for (const step of this.result.steps) {
                step.screenshot = step.screenshot ? path.basename(step.screenshot) : null;
            }

            this.status = 'finished';

            return;
        }

        this.failWithout(code, error);
    }

    failWithout(code, error) {
        const cause = this.lastError ?? (code === 0 ? null : this.stderr.trim() || `opencode exited with code ${code}`);

        this.fail(cause ? `${cause} (${error})` : error);
    }

    signal(name) {
        if (!this.child?.pid) {
            return;
        }

        try {
            process.kill(-this.child.pid, name);
        } catch {}
    }

    stop(reason) {
        if (this.status !== 'running' || this.stopReason) {
            return;
        }

        this.stopReason = reason;
        this.signal('SIGTERM');

        const escalate = setTimeout(() => this.signal('SIGKILL'), KILL_GRACE_MS);

        this.done.finally(() => clearTimeout(escalate));
    }

    async killStragglers() {
        let pids;

        try {
            pids = (await readdir('/proc')).filter((name) => /^\d+$/.test(name));
        } catch {
            return;
        }

        await Promise.all(pids.map(async (pid) => {
            try {
                const cmdline = await readFile(`/proc/${pid}/cmdline`, 'utf8');

                if (cmdline.includes(`${this.dir}/`)) {
                    process.kill(Number(pid), 'SIGKILL');
                }
            } catch {}
        }));
    }

    async screenshots() {
        const found = new Map();

        try {
            const entries = await readdir(this.workDir, { recursive: true, withFileTypes: true });

            for (const entry of entries) {
                if (entry.isFile() && SCREENSHOT_NAME.test(entry.name) && !found.has(entry.name)) {
                    found.set(entry.name, path.join(entry.parentPath, entry.name));
                }
            }
        } catch {}

        return new Map([...found].sort(([a], [b]) => a.localeCompare(b, 'en', { numeric: true })));
    }

    async snapshot() {
        const names = [...(await this.screenshots()).keys()];
        let result = this.result;

        if (result) {
            result = {
                ...result,
                steps: result.steps.map((step) => ({
                    ...step,
                    screenshot: names.includes(step.screenshot) ? step.screenshot : null,
                })),
            };
        }

        return { id: this.id, status: this.status, result, log: this.log, screenshots: names, error: this.error, usage: this.usage };
    }

    async destroy() {
        this.stop('deleted');
        await this.done;
        await rm(this.dir, { recursive: true, force: true, maxRetries: 3 });
    }
}
