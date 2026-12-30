import { execFile } from 'node:child_process';
import { createHash } from 'node:crypto';
import { lstat, mkdir, readdir, readFile, rm, writeFile } from 'node:fs/promises';
import path from 'node:path';
import { promisify } from 'node:util';
import { buildFixConfig } from './opencode.js';
import { createRedactor } from './redact.js';
import { Run } from './run.js';

const MAX_ARCHIVE_BYTES = 100 * 1024 * 1024;
const MAX_FILES = 20;
const MAX_FILE_BYTES = 200 * 1024;
const PROTECTED = /(^|\/)(\.github|\.gitlab|\.circleci|\.buildkite|\.husky|\.githooks|\.git|\.devcontainer|\.vscode|bin|scripts)\/|(^|\/)(\.env[^\/]*|\.gitlab-ci\.yml|\.gitmodules|\.npmrc|bitbucket-pipelines\.yml|azure-pipelines\.yml|Jenkinsfile|Dockerfile[^\/]*|docker-compose[^\/]*\.ya?ml|Makefile|justfile|Rakefile|Procfile|package\.json|composer\.json|[^\/]*[.-]lock(\.[a-z]+)?|[^\/]*\.lockb|go\.(mod|sum)|Gemfile|requirements[^\/]*\.txt|pyproject\.toml|setup\.py|conftest\.py|phpunit\.xml[^\/]*|[^\/]*\.config\.[cm]?[jt]s|[^\/]*\.(sh|bash|ps1))$/i;
const PUBLIC_SETTINGS = ['AWS_REGION', 'CLOUDFLARE_ACCOUNT_ID'];
const IGNORED = new Set(['node_modules', 'vendor', '.opencode']);

async function removeLinks(directory) {
    for (const entry of await readdir(directory, { withFileTypes: true })) {
        const target = path.join(directory, entry.name);

        if (entry.isSymbolicLink()) {
            await rm(target, { force: true });
        } else if (entry.isDirectory()) {
            await removeLinks(target);
        }
    }
}

async function filesIn(root, directory = '') {
    const found = [];

    for (const entry of await readdir(path.join(root, directory), { withFileTypes: true })) {
        const relative = path.posix.join(directory, entry.name);

        if (entry.isSymbolicLink()) {
            await rm(path.join(root, relative), { force: true });
        } else if (entry.isDirectory() && !IGNORED.has(entry.name)) {
            found.push(...await filesIn(root, relative));
        } else if (entry.isFile()) {
            found.push(relative);
        }
    }

    return found;
}

async function fingerprints(root) {
    const prints = new Map();

    for (const file of await filesIn(root)) {
        prints.set(file, createHash('sha256').update(await readFile(path.join(root, file))).digest('hex'));
    }

    return prints;
}

export function extractFix(text) {
    const blocks = [...text.matchAll(/^[ \t]*```json[ \t]*\r?\n([\s\S]*?)^[ \t]*```[ \t]*$/gm)];

    try {
        const data = JSON.parse(blocks.at(-1)[1]);

        if (typeof data.fixed === 'boolean' && typeof data.summary === 'string') {
            return { result: { fixed: data.fixed, summary: data.summary } };
        }
    } catch {}

    return { error: 'The agent did not end with a ```json block holding "fixed" and "summary"' };
}

export class FixRun extends Run {
    async prepare() {
        const directories = await this.workspace();

        await this.download();
        this.before = await fingerprints(this.workDir);
        await this.writeConfig(directories.configDir, buildFixConfig(this.request));

        return this.environment(directories);
    }

    async download() {
        const { archiveUrl } = this.request;
        const response = await fetch(archiveUrl, {
            headers: { authorization: `Bearer ${this.request.secrets.REPOSITORY_TOKEN}`, 'user-agent': 'Proofrun' },
            signal: AbortSignal.timeout(120000),
        });

        if (!response.ok) {
            throw new Error(`Could not download the repository (${response.status})`);
        }

        const chunks = [];
        let size = 0;

        for await (const chunk of response.body) {
            size += chunk.length;

            if (size > MAX_ARCHIVE_BYTES) {
                throw new Error('The repository is too large to fix automatically');
            }

            chunks.push(chunk);
        }

        const archive = path.join(this.dir, 'repository.tar.gz');

        await mkdir(this.workDir, { recursive: true });
        await writeFile(archive, Buffer.concat(chunks), { mode: 0o600 });
        await promisify(execFile)('tar', ['-xzf', archive, '-C', this.workDir, '--strip-components=1', '--no-same-owner']);
        await rm(archive);
        await removeLinks(this.workDir);
    }

    async conclude(code) {
        const { result, error } = extractFix(this.texts.join('\n'));

        if (!result) {
            return this.failWithout(code, error);
        }

        const changes = result.fixed ? await this.collect() : [];

        if (changes === null) {
            return;
        }

        this.result = { fixed: result.fixed && changes.length > 0, summary: this.redact(result.summary) };
        this.changes = changes;
        this.status = 'finished';
    }

    async collect() {
        const credentials = Object.fromEntries(Object.entries(this.request.env).filter(([name]) => !PUBLIC_SETTINGS.includes(name)));
        const scrub = createRedactor({ ...credentials, ...this.request.secrets });
        const after = await fingerprints(this.workDir);
        const changed = [...after].filter(([file, print]) => this.before.get(file) !== print).map(([file]) => file);
        const deleted = [...this.before.keys()].filter((file) => !after.has(file));
        const paths = [...changed, ...deleted];
        const forbidden = paths.find((file) => PROTECTED.test(file));

        if (forbidden) {
            return this.refuse(`The fix changed ${forbidden}, which Proofrun never changes`);
        }

        if (paths.length > MAX_FILES) {
            return this.refuse(`The fix changed more than ${MAX_FILES} files`);
        }

        const changes = deleted.map((file) => ({ path: file, content: null }));

        for (const file of changed) {
            const { size } = await lstat(path.join(this.workDir, file));
            const bytes = await readFile(path.join(this.workDir, file));
            const content = bytes.toString('utf8');

            if (size > MAX_FILE_BYTES || bytes.includes(0) || !Buffer.from(content, 'utf8').equals(bytes) || scrub(content) !== content) {
                return this.refuse(`The fix wrote ${file} in a form Proofrun will not commit`);
            }

            changes.push({ path: file, content });
        }

        return changes;
    }

    refuse(message) {
        this.fail(message);

        return null;
    }

    async screenshots() {
        return new Map();
    }

    async snapshot() {
        const { id, status, result, log, error, usage } = this;

        return { id, status, result, log, error, usage, screenshots: [], changes: this.changes ?? [] };
    }
}
