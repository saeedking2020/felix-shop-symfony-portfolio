#!/bin/sh
set -eu
sandbox=$(mktemp -d)
trap 'rm -rf "$sandbox"' EXIT
trap 'exit 0' INT TERM
export APP_ENV=e2e APP_DEBUG=1 APP_SECRET=browser-tests-only
export DATABASE_URL="sqlite:///$sandbox/shop.sqlite" MAILER_DSN=null://null STRIPE_SECRET_KEY=sk_test_placeholder
export E2E_UPLOADS="$sandbox/uploads"
php e2e/support/seed.php
php -S 127.0.0.1:8791 -t public e2e/support/router.php >"$sandbox/server.log" 2>&1 &
server_pid=$!
trap 'kill "$server_pid" 2>/dev/null || true; exit 0' INT TERM
wait "$server_pid"
