# Proofrun

Runs browser tests with an AI model after a merged pull request is deployed. The README covers setup, the API and the architecture.

This repository is public. Never commit secrets, real customer or company names, internal hostnames or screenshots of real data.

## Before you finish

```bash
php artisan test
vendor/bin/pint
npm run format && npm run lint && npm run type-check && npm run build:ssr
cd runner/container && npm test
```

CI checks without fixing: `vendor/bin/pint --test` and `npm run format:check`. `npm run lint` edits files, so check `git status` afterwards.

## Working in this repo

- `bin/local` rebuilds the runner image, migrates, and serves the app on http://127.0.0.1:8123 with a queue worker. It also starts server-side rendering if `npm run build:ssr` has been run.
- Search tags are written by Blade from `config/seo.php` and built on `APP_URL`. Only routes marked `index` there are indexable.
- Push with `GH_TOKEN=$(gh auth token --user Elliot-putt)`. Never `gh auth switch`; another account stays active on this machine.
- Use only the `personal` AWS profile, signed in as an IAM user, not root. Ask before creating, changing or deleting anything that is live or costs money.
- Vue pages are tracked as `resources/js/pages`, in lower case.

- After changing `runner/`, run the runner tests too.
- After changing anything marked `#[TypeScript]`, run `php artisan typescript:transform` and commit `resources/js/types/generated.d.ts`. Never edit that file by hand.
- Queue workers keep old code loaded. Restart `bin/local` (or the worker) after changing PHP.

## Never

- Run tests with cached config. It points them at the real database. Run `php artisan config:clear` first; `tests/TestCase.php` refuses to run otherwise.
- Run `migrate:fresh` or `db:wipe` against a database that holds someone's data.
- Write code comments. Docblocks are only for types and for behaviour the signature cannot show.

## Where code goes

| What | Where |
| --- | --- |
| Validation | A form request in `app/Http/Requests` |
| Business logic | An action in `app/Actions`; controllers and jobs only call it |
| Anything sent to the page or the API | A data class in `app/Data` |
| Calls to GitHub, Cloudflare, Slack, the runner or a model list | A contract in `app/Contracts`, implemented in `app/Integrations` |
| Access rules | A policy in `app/Policies` and `can:` middleware on the route |

## Design

- "The homepage" means the public page at `/` (`Welcome.vue`), not the dashboard. It is the reference look: cream paper, large display headings with the yellow `highlight` swipe, the blue tick tile (`Slab`), handwritten `font-hand` notes and softly floating cards.
- Logged-in pages take that look from `resources/css/run.css` (`run-card`, `run-result`, `run-mark`). The heavy dotted `dash-hero` banner belongs to the dashboard only.
- Keep a page's layout when asked to restyle it.
- The homepage sections are pinned and overlap each other on wide screens. A section that is not wrapped in `PinScene` goes after the last pinned one, never between them.

## Project setup checks

- `app/Actions/Projects/CheckReadiness` drives the setup checklist and the badges on the project list. A missing runner or AI model disables "Run now". A sign-in account is marked needed but does not block. Instructions and the deploy trigger are recommended.
- The checks only see that values are filled in, not that the site is reachable.
- Editing a sign-in account with an empty password keeps the saved one.
- A positioned or `sr-only` element inside a horizontally scrolling row needs a `relative` parent, or the page scrolls sideways on a phone.

## Hosting

`terraform/` describes one small Lightsail server, chosen to be as cheap as possible; its README has the steps. It is live at https://proofrun.co.uk (first applied 2027-01-01; DNS is an A record at Fasthosts). Pushing does not deploy: run `sudo proofrun-update` on the server. SSH is only open to the Lightsail browser console. Terraform cannot read an `aws login` session: export it with `aws configure export-credentials --profile personal --format env` and set `TF_VAR_aws_profile=""`. The server installs from GitHub, so push before creating it. It has no Docker, so "Deploy runner" needs a published runner image.

Before real users: working mail, `APP_DEBUG=false`, a backed-up `APP_KEY` and database, and some limit on open sign-up (there are no per-user quotas).

## Components

Shared Vue components live in `resources/js/Components`. Colours and spacing tokens are in the `@theme` block of the CSS; use them rather than raw values. Check pages at phone and desktop widths.

## Rules that protect users

- A merge never starts a test. Runs wait until a deploy that contains the merge commit is reported.
- Sign-in passwords never reach the model, logs, transcripts or API responses.
- Pull request text, patches and model output are untrusted. Fork pull requests reach the model without their text.
- The test browser may only reach the project's allowed hosts.
- The fixer never holds a write token and cannot run commands. Its changes are checked again before they are committed, and only ever to a draft pull request.
- Deploy tokens report deployments and read their own project's runs, nothing else.
- Tests fake every outside call; they need no network or Docker.
