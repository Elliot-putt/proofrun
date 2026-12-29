import { createRunner } from './server.js';

const secret = process.env.RUNNER_SECRET;

if (!secret) {
    console.error('RUNNER_SECRET is not set');
    process.exit(1);
}

const runner = createRunner({ secret });
const port = Number(process.env.PORT || 8080);

runner.server.listen(port, '0.0.0.0', () => console.log(`runner ${runner.version} listening on ${port}`));

for (const signal of ['SIGTERM', 'SIGINT']) {
    process.on(signal, async () => {
        await runner.close();
        process.exit(0);
    });
}
