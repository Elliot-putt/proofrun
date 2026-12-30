import { Container, getContainer } from '@cloudflare/containers';
import { version } from '../../container/package.json';

const ID = /^[A-Za-z0-9_-]{1,64}$/;
const ROUTE = /^\/runs\/([^/]+)(\/screenshots\/[^/]+|\/transcript)?$/;
const PORT = 8080;
const DEFAULT_TIMEOUT_SECONDS = 900;
const START_GRACE_MS = 120000;

const json = (status, body) => Response.json(body, { status });

const notFound = () => json(404, { error: 'Not found' });

const lost = (id) => json(200, {
    id,
    status: 'errored',
    result: null,
    log: [],
    screenshots: [],
    error: 'The runner container stopped and the run was lost',
});

export class RunnerContainer extends Container {
    defaultPort = PORT;
    sleepAfter = '10m';

    constructor(ctx, env) {
        super(ctx, env);
        this.envVars = { RUNNER_SECRET: env.RUNNER_SECRET };
    }

    async fetch(request) {
        const [, id, screenshot] = ROUTE.exec(new URL(request.url).pathname) ?? [];
        const stored = await this.ctx.storage.get('run');

        if (request.method === 'POST' && !screenshot) {
            return this.startRun(request, id, stored);
        }

        if (!stored) {
            return notFound();
        }

        if (request.method === 'DELETE' && !screenshot) {
            return this.deleteRun(request, id);
        }

        if (request.method !== 'GET') {
            return notFound();
        }

        if (!this.ctx.container.running) {
            return screenshot ? notFound() : lost(id);
        }

        const response = await this.containerFetch(request, PORT);

        return response.status === 404 && !screenshot ? lost(id) : response;
    }

    async startRun(request, id, stored) {
        if (stored) {
            return json(409, { error: 'Run already exists' });
        }

        const body = await request.text();
        let timeoutSeconds = DEFAULT_TIMEOUT_SECONDS;

        try {
            timeoutSeconds = Number(JSON.parse(body).timeoutSeconds) || DEFAULT_TIMEOUT_SECONDS;
        } catch {}

        const response = await this.containerFetch(new Request(request.url, {
            method: 'POST',
            headers: request.headers,
            body,
        }), PORT);

        if (response.status === 202) {
            await this.ctx.storage.put('run', { id, deadline: Date.now() + timeoutSeconds * 1000 + START_GRACE_MS });
        }

        return response;
    }

    async deleteRun(request, id) {
        if (this.ctx.container.running) {
            await this.containerFetch(request, PORT).catch(() => {});
            await this.destroy();
        }

        await this.ctx.storage.delete('run');

        return json(200, { id, deleted: true });
    }

    async onActivityExpired() {
        const stored = await this.ctx.storage.get('run');

        if (stored && Date.now() < stored.deadline && await this.isRunInProgress(stored.id)) {
            return;
        }

        await this.stop();
    }

    async isRunInProgress(id) {
        try {
            const response = await this.containerFetch(`http://container/runs/${id}`, {
                headers: { authorization: `Bearer ${this.env.RUNNER_SECRET}` },
            }, PORT);

            return response.ok && (await response.json()).status === 'running';
        } catch {
            return true;
        }
    }
}

async function authorised(request, secret) {
    const encoder = new TextEncoder();
    const [given, expected] = await Promise.all(
        [request.headers.get('authorization') ?? '', `Bearer ${secret}`]
            .map((value) => crypto.subtle.digest('SHA-256', encoder.encode(value))),
    );

    return Boolean(secret) && crypto.subtle.timingSafeEqual(given, expected);
}

export default {
    async fetch(request, env) {
        const { pathname } = new URL(request.url);

        if (request.method === 'GET' && pathname === '/health') {
            return json(200, { ok: true, version });
        }

        if (!await authorised(request, env.RUNNER_SECRET)) {
            return json(401, { error: 'Unauthorized' });
        }

        const id = ROUTE.exec(pathname)?.[1];

        if (!id || !ID.test(id)) {
            return notFound();
        }

        return getContainer(env.RUNNER, id).fetch(request);
    },
};
