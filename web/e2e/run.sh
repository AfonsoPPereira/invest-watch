#!/bin/sh
# Builds the production image, starts it with invented prices and runs the
# end-to-end tests. Arguments go to Playwright, such as --headed.
set -eu
cd "$(dirname "$0")/.."

compose() { docker compose -f ../docker-compose.e2e.yml "$@"; }
finish() {
  status=$?
  [ "$status" -eq 0 ] || compose logs --tail 50 app
  compose down --volumes
}
trap finish EXIT

docker build -t invest-watch ..
compose up -d --wait
compose exec -T app php artisan db:seed --class=E2eSeeder --force

npx playwright test "$@"
