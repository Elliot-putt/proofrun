#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

: "${CLOUDFLARE_API_TOKEN:?CLOUDFLARE_API_TOKEN is required}"
: "${CLOUDFLARE_ACCOUNT_ID:?CLOUDFLARE_ACCOUNT_ID is required}"
: "${RUNNER_SECRET:?RUNNER_SECRET is required}"

if [ ! -d "$root/worker/node_modules" ]; then
    (cd "$root/worker" && npm ci --no-audit --no-fund) >&2
fi

exec node "$root/deploy.mjs" "$@"
