#!/usr/bin/env bash
# =============================================================================
# Production MySQL Prometheus Exporter User Bootstrap
# Reads MYSQL_EXPORTER_PASSWORD from container environment (never hardcoded).
# =============================================================================
set -euo pipefail

if [ -z "${MYSQL_EXPORTER_PASSWORD:-}" ]; then
    echo "[init-prod] ERROR: MYSQL_EXPORTER_PASSWORD must be set in production .env" >&2
    exit 1
fi

# Escape single quotes safely for SQL string literal
ESCAPED_PASS="${MYSQL_EXPORTER_PASSWORD//\'/\'\'}"

MYSQL_PWD="${MYSQL_ROOT_PASSWORD}" mysql -u root <<-EOSQL
    CREATE USER IF NOT EXISTS 'exporter'@'172.%' IDENTIFIED BY '${ESCAPED_PASS}' WITH MAX_USER_CONNECTIONS 3;
    GRANT PROCESS, REPLICATION CLIENT, SELECT ON *.* TO 'exporter'@'172.%';
    FLUSH PRIVILEGES;
EOSQL
