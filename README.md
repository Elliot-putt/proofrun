# Proofrun

End-to-end tests that run themselves after you deploy.

A pull request merges, your pipeline says it is live, and an AI reads the change, opens a real browser and checks that it works. You get a verdict, the steps it took and screenshots, posted on the pull request. You write no test scripts.

![Proofrun landing page](docs/screenshots/landing.png)

Proofrun is a Laravel and Vue app that you host yourself. It is free and MIT licensed. You bring your own AI key, and the browser runs in a container in your own Cloudflare account or in Docker on your machine.

## How it works

1. You connect GitHub and pick a repository and the branch that deploys.
2. You give Proofrun the login page, named test accounts and any instructions.
3. When a pull request merges, a run waits for your deploy.
4. Your pipeline calls the deploy endpoint.
5. [OpenCode](https://opencode.ai) drives Chromium through [Playwright MCP](https://github.com/microsoft/playwright-mcp) in a container in **your own** Cloudflare account.
6. The verdict, steps and screenshots are saved and posted as a comment on the pull request.

```mermaid
sequenceDiagram
    participant GH as GitHub
    participant CI as Your pipeline
    participant PR as Proofrun
    participant R as Runner container
    participant App as Your staging site

    GH->>PR: Webhook: pull request merged
    Note over PR: Run waits for the deploy
    CI->>PR: POST /api/deployments
    PR->>GH: Read the title, description and diff
    PR->>R: Start a run (prompt, model, named secrets)
    R->>App: Chromium signs in and tries the change
    PR->>R: Poll for the result, transcript and screenshots
    PR->>GH: Comment the verdict on the pull request
```

A run ends as one of:

| Verdict | Meaning |
| --- | --- |
| Passed | The change works |
| Failed | The change broke something |
| Skipped | Nothing a browser could check, such as docs or CI only |
| Could not test | The tester could not get far enough, for example it could not sign in |
| Errored | The runner or the model failed before giving a verdict |

![From merge button to verdict](docs/screenshots/landing-flow.png)

## A tour

All screenshots use invented demo data.

### Dashboard

What happened in the last 24 hours: runs waiting on you, the pipeline from merge to verdict, passes and failures by hour, test times and the most common failure reasons.

![Dashboard](docs/screenshots/dashboard.png)

### Runs

Every run across your projects. Filter by status, project and time, or search the title, pull request number or reason.

![Runs table](docs/screenshots/runs.jpg)

### A run

The summary, each step with its result, the screenshots the browser took, and the full conversation with the model: what it was asked, what it said and every browser action. Passwords show only as secret names such as `SHOPPER_PASSWORD`.

![A failed run with the model conversation](docs/screenshots/run.jpg)

### Project settings

Where to test, which other hosts the browser may reach, instructions for the tester and which model to use.

![Project settings](docs/screenshots/project-settings.png)

Each project has named sign-in accounts. The model sees the name, never the password.

![Sign-in accounts](docs/screenshots/project-accounts.png)

### Connections

GitHub accounts, the Cloudflare account that hosts the runner, and your AI models.

![Connections](docs/screenshots/connections.png)

## Safety

**Model conversations.** Each run keeps the full conversation with the model, including page contents the browser read from your site. Secrets are blanked out before it leaves the runner, and it is encrypted in the database. It is deleted after 30 days (`PROOFRUN_TRANSCRIPT_DAYS`), together with the run's screenshots, by the Laravel scheduler, so run `php artisan schedule:work` or add the scheduler cron.

The tester reads pull request text, which anyone contributing to your repository may have written, so treat it as hostile.

- Passwords are passed to the browser as named secrets, so the model only ever sees their names.
- The tester has browser tools only: no shell and no file access.
- The browser can reach your login page's host and the hosts you list on the project. Everything else is blocked in the runner, so add your asset and sign-in hosts if pages look broken.
- Descriptions of pull requests from forks are left out.
- Test runs stop if your GitHub account loses write access to the repository.

Use test accounts on a test environment. A tester that has been talked into it could still type a password into the wrong field of your own app.

On a public install keep `APP_ENV=production`, so email verification is on (this needs working mail), set `PROOFRUN_ADMIN_EMAIL` and leave the local runner driver off. Behind a load balancer or CDN, list its addresses in `PROOFRUN_TRUSTED_PROXIES` (comma separated, or `*`) so rate limits see the real visitor. A deployed runner is only called over https on a host in `PROOFRUN_RUNNER_HOSTS` (default `workers.dev`); add your own domain there if the runner sits behind one.

## Run it locally

You need PHP 8.4+, Composer, Node 22.12+ and Docker.

```bash
git clone https://github.com/Elliot-putt/proofrun.git
cd proofrun
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build
```

Set these in `.env`:

```dotenv
APP_URL=http://127.0.0.1:8123
PROOFRUN_RUNNER_DRIVER=local
PROOFRUN_RUNNER_URL=http://127.0.0.1:8080
PROOFRUN_RUNNER_SECRET=any-long-random-string
```

Then one command builds the runner image and starts it, the web server on port 8123 and the queue worker:

```bash
bin/local
```

The queue worker is required: it starts runs, collects results and deploys runners.

Only `/` and `/how-it-works` are open to search engines; its title, description and structured data are in `config/seo.php`. Canonical addresses, `robots.txt` and `sitemap.xml` are built from `APP_URL`, so set it to the public address.

If the site you are testing runs on your own machine, give the project a `http://host.docker.internal:<port>` address.

## Set up in the app

1. Register, then open **Connections**.
2. **GitHub App**: one click creates it from a manifest, with the right permissions. This also turns on "Sign in with GitHub". On a public install only the address in `PROOFRUN_ADMIN_EMAIL` can do this.
3. **GitHub account**: connect, then choose which repositories the app can see.
4. **AI model**: paste a key for Anthropic, OpenAI, Gemini, AWS Bedrock (a Bedrock API key and region), OpenRouter, Mistral, Groq, xAI or DeepSeek. Cloudflare Workers AI needs no key.
5. **Cloudflare** (not needed with the local runner): log in with Cloudflare or paste an API token, then **Deploy runner**. Containers need the Workers Paid plan.
6. Create a **project**: pick the repository and branch, give the login page, and add sign-in accounts.

Claude Pro and Max subscriptions cannot be used by third-party apps, so Claude needs an API key.

## Tell Proofrun about deploys

Each project has its own token, shown once when the project is created. You can create a new one on the project's **Deploy trigger** tab.

```bash
curl --fail-with-body -X POST https://your-proofrun.example/api/deployments \
  -H "Authorization: Bearer $PROOFRUN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"commit": "'"$GIT_SHA"'"}'
```

Send the `commit` you deployed. Every waiting pull request it contains is tested, and ones merged after it keep waiting. With nothing waiting, the commit's pull request is tested, or a smoke test runs if it has none. The response lists the runs with a `status_url` your pipeline can poll using the same token.

Merge notifications need GitHub to reach Proofrun. On a local address the webhook is left off, and the deploy call finds the pull request itself.

A GitHub deployment status does the same, for commits on the branch that deploys.

## API

The API uses Laravel Sanctum bearer tokens. Create a personal token under your profile and pick what it can do.

| Request | Token needs |
| --- | --- |
| `GET /api/projects` | `projects:read` |
| `GET /api/runs` (same filters as the runs page) | `runs:read` |
| `GET /api/runs/{run}` | `runs:read`, or the project's deploy token |
| `GET /api/runs/{run}/transcript` | `runs:read` |
| `POST /api/projects/{project}/runs` | `runs:write` |
| `POST /api/runs/{run}/release` | `runs:write` |
| `POST /api/deployments` | the project's deploy token |

## Instructions, Slack and automatic fixes

- **Instructions:** on a project's settings, **Generate from your repository** has your model read the code and draft how to get around the app. Nothing is saved until you do.
- **Slack:** connect a bot or user token under Connections and pick a channel per project. A failed run is posted once per commit.
- **Automatic fixes** (on by default, per project): after a failure the runner downloads the repository with a read-only token, and your model edits files without running anything. Proofrun checks the changes, opens a draft pull request and links it from the run and the Slack post. CI, build, dependency, script, container and environment files are never changed (where a private repository cannot hold drafts, the pull request is opened titled `[Unreviewed]`), fork changes and failed fixes are left for a person, and the GitHub App needs **Contents: write**. Your CI runs on the branch it opens, so treat it like a pull request from someone you have not met.

## Cloudflare login

To offer "Log in with Cloudflare", create an OAuth client as described in [socialite-cloudflare](https://github.com/Elliot-putt/socialite-cloudflare), with `/connections/cloudflare/callback` as the redirect path, and set `CLOUDFLARE_CLIENT_ID` and `CLOUDFLARE_CLIENT_SECRET`.

## Deploying runners from a server

"Deploy runner" runs `runner/deploy.sh`, which needs Node on the Proofrun server, plus Docker unless `PROOFRUN_RUNNER_IMAGE` points at a published image. See [runner/README.md](runner/README.md).

## Architecture

Laravel 13 with Inertia and Vue 3 (TypeScript, Tailwind). SQLite by default. Jobs run on the database queue. The runner is a separate Node service in a container.

```
app/
  Actions/        One class per thing the app does (queue a run, record a result, connect Cloudflare)
  Contracts/      Interfaces for GitHub, Cloudflare, the runner and the model catalogue
  Integrations/   The HTTP clients behind those interfaces
  Data/           Typed data objects sent to the frontend; TypeScript types are generated from them
  Enums/          Run status, run trigger, AI provider, runner status
  Http/           Thin controllers, form requests and middleware
  Jobs/           StartTestRun, PollTestRun, DeployRunner, PruneRunScreenshots
  Models/         Project, TestRun, RunEvent, credentials and connections
  Policies/       Who may see or change a project, run or connection
  Services/Runs/  Prompt builder, pull request comment and screenshot store
resources/
  js/pages/       Inertia pages: dashboard, runs, projects, connections, auth
  js/Components/  Shared Vue components, plus the landing page and dashboard pieces
  views/prompts/  The prompt the tester is given, one Blade file per section
routes/
  web.php         Landing page and dashboard
  proofrun.php    Projects, runs, connections and GitHub sign-in
  api.php         Deploy endpoint, run status and the GitHub webhook
runner/
  container/      The image: a Node HTTP server that runs OpenCode, Playwright MCP and Chromium
  worker/         Cloudflare Worker that gives each run its own container
  deploy.sh       Non-interactive deploy into a Cloudflare account
tests/Feature/    PHPUnit feature tests
bin/local         Starts the runner, web server and queue worker for local use
```

How a run moves through the code:

1. `HandleGitHubWebhook` sees a merge and `HoldRunForDeploy` creates a run that waits.
2. The deploy endpoint calls `ReleaseDeployedRuns`, which queues the run.
3. The `StartTestRun` job calls `LaunchRun`, which builds the prompt with `PromptBuilder` and sends it to the runner.
4. The `PollTestRun` job calls `CollectRunResult`, which pulls the transcript and, when the runner finishes, stores the verdict, steps and screenshots.
5. `PublishRunResult` comments on the pull request.

## Tests

```bash
php artisan test
vendor/bin/pint --test
npm run lint
npm run format:check
npm run type-check
```

The PHP tests are feature tests in `tests/Feature`. They use an in-memory SQLite database and fake the GitHub, Cloudflare and runner calls, so they need no network and no Docker. They cover the webhook and access rules, the deploy endpoint and run lifecycle, run safety (secrets, forks, allowed hosts), connections, the dashboard and auth.

The runner has its own tests:

```bash
cd runner/container
npm ci
npm test
```

GitHub Actions runs the tests, the type check and the linters on pushes and pull requests to `main` and `develop`.

## Licence

[MIT](LICENSE)
