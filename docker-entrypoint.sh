#!/bin/sh
# Prepares the database, then runs the scheduler beside the server.
set -eu
if [ "${1:-}" = frankenphp ]; then
  php artisan migrate --force
  php artisan optimize
  if [ "${RUN_SCHEDULER:-true}" = true ]; then
    # Restarted if it ever stops, or the updates would end without a sign.
    (while true; do php artisan schedule:work || true; sleep 5; done) &
  fi
fi
exec "$@"
