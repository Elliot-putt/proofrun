import { spawnSync } from 'node:child_process';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));
const worker = path.join(root, 'worker');
const image = process.argv[2] || process.env.RUNNER_IMAGE || 'build';

function fail(message) {
    console.error(message);
    process.exit(1);
}

const config = JSON.parse(readFileSync(path.join(worker, 'wrangler.jsonc'), 'utf8'));

config.name = process.env.RUNNER_NAME || config.name;
config.containers[0].instance_type = process.env.RUNNER_INSTANCE_TYPE || config.containers[0].instance_type;

if (image !== 'build') {
    const external = /^(docker\.io|registry\.cloudflare\.com|\d{12}\.dkr\.ecr\.[a-z0-9-]+\.amazonaws\.com|[a-z0-9-]+-docker\.pkg\.dev)\/.+(:[\w.-]+|@sha256:[a-f0-9]{64})$/;

    if (!external.test(image)) {
        fail(`Unsupported image reference "${image}". Use a tagged docker.io/, registry.cloudflare.com/, ECR or Artifact Registry reference (GHCR is not supported by Cloudflare), or "build".`);
    }

    config.containers[0].image = image;
} else if (spawnSync('docker', ['info'], { stdio: 'ignore' }).status !== 0) {
    fail('Building the image needs a running Docker daemon. Pass a prebuilt image reference instead.');
}

const scratch = mkdtempSync(path.join(tmpdir(), 'proofrun-deploy-'));
const configFile = path.join(worker, `.wrangler.deploy.${process.pid}.json`);
const secretsFile = path.join(scratch, 'secrets.json');
const outputFile = path.join(scratch, 'output.ndjson');
let url = null;
let status = 1;

try {
    writeFileSync(configFile, JSON.stringify(config, null, 2));
    writeFileSync(secretsFile, JSON.stringify({ RUNNER_SECRET: process.env.RUNNER_SECRET }), { mode: 0o600 });

    const env = {
        ...process.env,
        CI: 'true',
        WRANGLER_SEND_METRICS: 'false',
        WRANGLER_OUTPUT_FILE_PATH: outputFile,
    };

    delete env.CLOUDFLARE_API_KEY;
    delete env.CLOUDFLARE_EMAIL;
    delete env.RUNNER_SECRET;

    const args = ['deploy', '--config', configFile, '--secrets-file', secretsFile];

    if (process.env.DRY_RUN) {
        args.push('--dry-run');
    }

    status = spawnSync(path.join(worker, 'node_modules', '.bin', 'wrangler'), args, {
        cwd: worker,
        env,
        stdio: ['ignore', 2, 2],
    }).status;

    if (status === 0 && !process.env.DRY_RUN) {
        const entries = readFileSync(outputFile, 'utf8').trim().split('\n').map((line) => JSON.parse(line));
        const target = entries.findLast((entry) => entry.type === 'deploy')?.targets
            ?.map((value) => value.split(' ')[0])
            .find((value) => value.includes('.workers.dev'));

        url = target ? (target.startsWith('https://') ? target : `https://${target}`) : null;
    }
} finally {
    rmSync(configFile, { force: true });
    rmSync(scratch, { recursive: true, force: true });
}

if (status !== 0) {
    fail('wrangler deploy failed');
}

if (process.env.DRY_RUN) {
    console.error('Dry run only, nothing was deployed');
} else if (!url) {
    fail('Deployed, but wrangler reported no workers.dev URL. Check that the account has a workers.dev subdomain.');
} else {
    console.log(url);
}
