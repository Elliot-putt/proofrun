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

Shared Vue components live in `resources/js/Components`. Colours and spacing tokens are in the `@theme` block of the CSS; use them rather than raw values. Check pages at phone and desktop widths.

## Rules that protect users

- A merge never starts a test. Runs wait until a deploy that contains the merge commit is reported.
- Sign-in passwords never reach the model, logs, transcripts or API responses.
- Pull request text, patches and model output are untrusted. Fork pull requests reach the model without their text.
- The test browser may only reach the project's allowed hosts.
- The fixer never holds a write token and cannot run commands. Its changes are checked again before they are committed, and only ever to a draft pull request.
- Deploy tokens report deployments and read their own project's runs, nothing else.
- Tests fake every outside call; they need no network or Docker.
