#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# NEXORA HR — Application Container Entrypoint
# Supports dynamic $PORT binding for PaaS platforms (e.g. Render) while keeping
# port 80 as the default for local Docker Compose and VPS deployments.
# Also optionally supervises the embedded Ratchet WebSocket server when
# WS_ENABLED=true and WS_EMBEDDED=true (single-container PaaS deployments).
# =============================================================================

APP_PORT="${PORT:-80}"

if [[ "$APP_PORT" =~ ^[0-9]+$ ]] && [ "$APP_PORT" -ne 80 ]; then
    sed -ri "s/^Listen [0-9]+/Listen ${APP_PORT}/" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

# In production, disable OPcache filesystem timestamp checks for maximum throughput
if [ "${APP_ENV:-production}" = "production" ]; then
    cat > /usr/local/etc/php/conf.d/zz-opcache-prod.ini <<'EOF'
[opcache]
opcache.validate_timestamps = 0
opcache.revalidate_freq = 0
EOF
fi

# Ensure runtime storage directories exist and are writable by www-data
mkdir -p \
    /var/www/html/storage/logs \
    /var/www/html/storage/locks \
    /var/www/html/storage/exports \
    /var/www/html/storage/uploads/avatars \
    /var/www/html/storage/uploads/leave_documents \
    /var/www/html/storage/uploads/support_attachments \
    /var/www/html/storage/uploads/hr_support_attachments \
    /var/www/html/storage/uploads/announcement_attachments
chown -R www-data:www-data /var/www/html/storage
chmod -R 0775 /var/www/html/storage

# Optionally launch embedded Ratchet WebSocket server (Render / single-container PaaS)
WS_ENABLED_LC="$(printf '%s' "${WS_ENABLED:-false}" | tr '[:upper:]' '[:lower:]')"
WS_EMBEDDED_LC="$(printf '%s' "${WS_EMBEDDED:-false}" | tr '[:upper:]' '[:lower:]')"

if [ "$WS_ENABLED_LC" = "true" ] || [ "$WS_ENABLED_LC" = "1" ]; then
    if [ "$WS_EMBEDDED_LC" = "true" ] || [ "$WS_EMBEDDED_LC" = "1" ]; then
        echo "[entrypoint] Starting embedded Ratchet WebSocket server on ${WS_LISTEN_HOST:-127.0.0.1}:${WS_PORT:-8090}..."
        (
            while true; do
                runuser -u www-data -- php /var/www/html/bin/realtime-server.php || true
                echo "[entrypoint] Embedded WebSocket server exited; restarting in 3s..." >&2
                sleep 3
            done
        ) &
    fi
fi

exec "$@"
