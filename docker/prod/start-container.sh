#!/bin/sh
# Production entrypoint (Railway).
#
# Caches are built HERE, not in the image, so they capture Railway's runtime
# environment rather than build-time placeholders.
#
# ---------------------------------------------------------------------------
# Migrations moved here from Railway's Pre-Deploy Command (2026-11-30)
# ---------------------------------------------------------------------------
#
# They used to live in `preDeployCommand`, so that a failed migration aborted
# the deploy instead of booting a half-migrated app. That is the better shape
# in principle, and it failed in practice: the pre-deploy container does not
# reliably resolve service reference variables, so `DB_URL` arrived empty.
#
# Laravel's default connection is `env('DB_CONNECTION', 'sqlite')`. With no
# DB_URL and no DB_CONNECTION, `migrate --force` quietly created a SQLite file
# INSIDE the pre-deploy container, migrated that, exited 0, and was thrown
# away. Postgres never saw a single statement, the deploy went green, and the
# app 500'd on the first write to a column that did not exist.
#
# The guard below is what makes moving them here safe: an unset DB_URL now
# stops the boot loudly instead of migrating the wrong database silently.
# `set -e` does the rest -- if `migrate` fails, this script exits, the
# healthcheck never passes, and Railway keeps the previous deployment live.
set -e

if [ -z "${DB_URL:-}" ] && [ -z "${DB_HOST:-}" ]; then
    echo "[start] FATAL: neither DB_URL nor DB_HOST is set."
    echo "[start] Refusing to boot, because Laravel would fall back to SQLite"
    echo "[start] and migrate a throwaway file instead of Postgres."
    echo "[start] Set DB_URL to the \${{Postgres.DATABASE_URL}} reference."
    exit 1
fi

echo "[start] caching config, routes and views"
php artisan config:cache
php artisan route:cache
php artisan view:cache

# `--force` because this is a non-interactive production boot. The migration
# list it prints is the record that it ran against the real database: if this
# says "Nothing to migrate" on a deploy that added one, something is wrong.
echo "[start] running migrations"
php artisan migrate --force --no-interaction

echo "[start] launching FrankenPHP on port ${PORT:-8080}"
exec frankenphp run --config /etc/caddy/Caddyfile
