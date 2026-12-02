#!/usr/bin/env bash
set -euo pipefail

# =============================================================================
# NEXORA HR — Application Container Entrypoint
# Supports dynamic $PORT binding for PaaS platforms (e.g. Render) while keeping
# port 80 as the default for local Docker Compose and VPS deployments.
# =============================================================================

APP_PORT="${PORT:-80}"

if [[ "$APP_PORT" =~ ^[0-9]+$ ]] && [ "$APP_PORT" -ne 80 ]; then
    sed -ri "s/^Listen [0-9]+/Listen ${APP_PORT}/" /etc/apache2/ports.conf
    sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${APP_PORT}>/" /etc/apache2/sites-available/000-default.conf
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

exec "$@"
