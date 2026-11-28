#!/bin/sh
# Startet eine lokale E2E-Instanz (APP_ENV=dev, SQLite) inkl. Seed und
# fuehrt die Playwright-Tests aus (siehe e2e/).
#
# Voraussetzungen: PHP 8.4, composer, node/npm, npx playwright install.
set -eu

cd "$(dirname "$0")/.."

export APP_ENV=dev
export APP_DEBUG=1
export APP_SECRET=dev-e2e-secret-0000000000000000000000000
export DATABASE_URL="sqlite:///var/e2e.db"
export MESSENGER_TRANSPORT_DSN=sync://
export OPENAI_API_KEY=
export DEFAULT_URI="http://127.0.0.1:8090"
export AFFILIATE_ENCRYPTION_KEY="$(php -r 'echo base64_encode(random_bytes(32));')"
export OPERATOR_EMAIL=e2e@example.com
export MAILER_DSN=null://null

rm -f var/e2e.db
php bin/console doctrine:database:create --if-not-exists 2>/dev/null || true
php bin/console doctrine:schema:update --force
php bin/console app:content:import fixtures/content/e2e-seed.json --publish --force

php -S 127.0.0.1:8090 public/index.php >/tmp/yourtrip-e2e-server.log 2>&1 &
SERVER_PID=$!
trap 'kill $SERVER_PID 2>/dev/null || true' EXIT

cd e2e
if [ ! -d node_modules ]; then
    npm install
fi
npx playwright test
