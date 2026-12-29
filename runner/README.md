# Proofrun runner

Runs AI-driven browser tests with [OpenCode](https://opencode.ai), [Playwright MCP](https://github.com/microsoft/playwright-mcp) and Chromium, behind a small HTTP API. It runs as a container, either in local Docker or in your own Cloudflare account.

| Path | What it is |
| --- | --- |
| `container/` | The image and the Node HTTP server |
| `worker/` | Cloudflare Worker that gives each run id its own container |
| `deploy.sh` | Non-interactive deploy into a Cloudflare account |
| `publish-image.workflow.yml` | GitHub Actions workflow that publishes the image to Docker Hub. Move it to `.github/workflows/` |

## Run locally

```sh
docker build -t proofrun-runner container
docker run --rm --init -p 127.0.0.1:8080:8080 -e RUNNER_SECRET=change-me proofrun-runner
```

To test an app served from your own machine, use `http://host.docker.internal:<port>` as the `startUrl`. On Linux add `--add-host host.docker.internal:host-gateway`.

```sh
curl -H 'authorization: Bearer change-me' http://127.0.0.1:8080/runs/demo -d '{
  "prompt": "Sign in with ADMIN_USERNAME and ADMIN_PASSWORD and check the dashboard appears.",
  "model": "anthropic/<model-id>",
  "env": {"ANTHROPIC_API_KEY": "..."},
  "secrets": {"ADMIN_USERNAME": "...", "ADMIN_PASSWORD": "..."},
  "startUrl": "http://host.docker.internal:3000/",
  "timeoutSeconds": 600
}'
curl -H 'authorization: Bearer change-me' http://127.0.0.1:8080/runs/demo
```

## API

`GET /health` is open. Everything else needs `Authorization: Bearer <RUNNER_SECRET>`.

| Request | Response |
| --- | --- |
| `POST /runs/{id}` | 202, or 409 if the id exists, or 422 for an invalid body |
| `GET /runs/{id}` | status, result, log, screenshot names, error |
| `GET /runs/{id}/screenshots/{name}` | PNG |
| `DELETE /runs/{id}` | kills the run and deletes its files |

`timeoutSeconds` is at most 3600. Model providers: `anthropic`, `openai`, `google`, `openrouter`, `amazon-bedrock`, `cloudflare-workers-ai`, `opencode`. Only the env variables belonging to the chosen provider are passed to OpenCode.

## Free OpenCode models

The `opencode` provider's free models generally do not work here. The OpenCode gateway answered `Free usage limit reached. Free models work in OpenCode` to a request whose built-in tools were all denied, while the same request with the default tools succeeded. The runner always denies the built-in tools, so use a provider with an API key.

## What the agent can and cannot do

- It gets an explicit list of Playwright tools. There is no shell, file access or web fetch, and no `browser_evaluate`, `browser_run_code_unsafe` or `browser_file_upload`.
- Secrets go into a Playwright MCP `--secrets` file. The model types a secret's name and the browser substitutes the value. Tool output shows `<secret>NAME</secret>`.
- Screenshots are never sent to the model (`--image-responses omit`), because they would show typed values. The model reads pages through accessibility snapshots.
- Log text, results and errors are redacted again by the runner, including URL-encoded and base64 forms.

Limits worth knowing:

- Screenshots show whatever the page shows, such as a username in a text field.
- Redaction matches exact values. A page that transforms a secret, for example by upper-casing it, defeats it.
- A prompt-injected agent can still type a secret into any field on any site it can reach. Use dedicated test accounts, never real credentials.
- Chromium runs without its own sandbox inside the container.

## Deploy to Cloudflare

Needs a Workers Paid plan (Containers), a registered workers.dev subdomain, Node 22.19 or newer, and an API token that can edit Workers Scripts and Containers.

```sh
export CLOUDFLARE_API_TOKEN=... CLOUDFLARE_ACCOUNT_ID=... RUNNER_SECRET=...
./deploy.sh docker.io/<namespace>/proofrun-runner:0.1.0
./deploy.sh build
```

The first form references a public Docker Hub image and needs no local Docker. The second builds `container/Dockerfile` locally and pushes it to the Cloudflare registry, so it needs Docker. The last line of stdout is the workers.dev URL. Everything else goes to stderr. `DRY_RUN=1` checks without deploying. `RUNNER_NAME` and `RUNNER_INSTANCE_TYPE` override the Worker name and instance type.

Cloudflare accepts images from its own registry, Docker Hub, Amazon ECR and Google Artifact Registry ([docs](https://developers.cloudflare.com/containers/platform-details/image-management/)). GHCR is not accepted. Docker Hub pulls are not cached by Cloudflare and are subject to Docker Hub rate limits.

The Worker uses the `@cloudflare/containers` class, which only works with the `default` scheduling policy. Cloudflare has deprecated that policy. Its replacement, `durable_object`, needs a rewrite of `worker/src/index.js` and does not pull from Docker Hub.

The default instance type is `standard-2` (1 vCPU, 6 GiB, 12 GB disk) with at most 5 instances. A container stays up while its run is in progress and sleeps 10 minutes after the last activity. Its results and screenshots are lost when it stops, so collect them promptly.

## Develop

```sh
cd container && npm ci && npm test
cd worker && npm ci && echo 'RUNNER_SECRET=change-me' > .dev.vars && npm run dev
```

The image publish workflow needs the `DOCKERHUB_USERNAME` and `DOCKERHUB_TOKEN` repository secrets.

## Network allowlist

Chromium is sent through a small proxy inside the container. Only the host of `startUrl` and the hosts in the job's optional `allowedHosts` array are reachable; anything else gets a 403 and a line in the run log. The job may also carry `systemPrompt`, which replaces the built-in agent prompt.
