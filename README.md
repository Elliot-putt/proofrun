# Proofrun

End-to-end tests that run themselves after you deploy.

A pull request merges, your pipeline says it is live, and an AI reads the change, opens a real browser and proves it works. You get a verdict, the steps it took and screenshots, posted on the pull request.

## How it works

1. You connect GitHub and pick a repository and the branch that deploys.
2. You give Proofrun the login page, named test accounts and any instructions.
3. When a pull request merges, a run waits for your deploy.
4. Your pipeline calls the deploy endpoint.
5. [OpenCode](https://opencode.ai) drives Chromium through [Playwright MCP](https://github.com/microsoft/playwright-mcp) in a container in **your own** Cloudflare account.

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

If the site you are testing runs on your own machine, give the project a `http://host.docker.internal:<port>` address.

## Set up in the app

1. Register, then open **Connections**.
2. **GitHub App**: one click creates it from a manifest, with the right permissions. This also turns on "Sign in with GitHub". On a public install only the address in `PROOFRUN_ADMIN_EMAIL` can do this.
3. **GitHub account**: connect, then choose which repositories the app can see.
4. **AI model**: paste a key for Anthropic, OpenAI, Gemini, AWS Bedrock (a Bedrock API key and region), OpenRouter, Mistral, Groq, xAI or DeepSeek. Cloudflare Workers AI and OpenCode's free models need no key.
5. **Cloudflare** (not needed with the local runner): log in with Cloudflare or paste an API token, then **Deploy runner**. Containers need the Workers Paid plan.

Claude Pro and Max subscriptions cannot be used by third-party apps, so Claude needs an API key.

## Tell Proofrun about deploys

Each project has its own token.

```bash
curl --fail-with-body -X POST https://your-proofrun.example/api/deployments \
  -H "Authorization: Bearer $PROOFRUN_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"commit": "'"$GIT_SHA"'"}'
```

Send `commit`, `pull_request`, or neither for a smoke test. The response lists the runs with a `status_url` your pipeline can poll using the same token.

Merge notifications need GitHub to reach Proofrun. On a local address the webhook is left off, and the deploy call finds the pull request itself.

## Cloudflare login

To offer "Log in with Cloudflare", create an OAuth client as described in [socialite-cloudflare](https://github.com/Elliot-putt/socialite-cloudflare), with `/connections/cloudflare/callback` as the redirect path, and set `CLOUDFLARE_CLIENT_ID` and `CLOUDFLARE_CLIENT_SECRET`.

## Deploying runners from a server

"Deploy runner" runs `runner/deploy.sh`, which needs Node on the Proofrun server, plus Docker unless `PROOFRUN_RUNNER_IMAGE` points at a published image. See [runner/README.md](runner/README.md).

## Development

```bash
php artisan test
vendor/bin/pint
npm run lint
npm run type-check
```

## Licence

MIT
