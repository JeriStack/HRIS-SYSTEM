# NEXORA HR — Deployment & Operations Guide

**Project:** NEXORA HR  
**Tagline:** People. Processes. Progress.  
**Version:** 3.1  
**Status:** Authoritative Operations & Deployment Guide  
**Date:** November 2026  
**Document Owner:** DevOps & Infrastructure Engineering Team  

---

## 1. Deployment Topology & Environments

NEXORA HR supports two primary production deployment topologies:
1. **Containerized Multi-Service (Recommended / Default):** `docker-compose.prod.yml` orchestrating Nginx (`:8080`/TLS), Apache/PHP 8.5 (`app`), MySQL 8.0 (`db`), Ratchet WebSocket (`realtime:8090`), Cron Scheduler (`scheduler`), Queue Worker (`worker`), and observability (`prometheus:9090`, `grafana:3100`). For Ubuntu 24.04 VPS host hardening before starting Docker, see [vps-provisioning.md](../devops/vps-provisioning.md).
2. **Direct Linux VPS / Bare-Metal:** Ubuntu 24.04 LTS host with native Nginx, PHP 8.5-FPM, MySQL 8.0, and Systemd-managed background daemons.

> For local Docker or XAMPP developer setup, see [installation-and-configuration-guide.md](installation-and-configuration-guide.md).

---

## 2. Production Docker Compose Deployment (`docker-compose.prod.yml`)

### 2.1 Prerequisites
* Hardened Linux host ([vps-provisioning.md](../devops/vps-provisioning.md)) with Docker Engine 24.0+ and Docker Compose v2.20+
* Allocated RAM: Minimum 2 GB (4 GB recommended)

### 2.2 Environment Setup
1. Clone the repository and prepare `.env` from `.env.production.example`:
   ```bash
   git clone https://github.com/JeriStack/HRIS-SYSTEM.git
   cd HRIS-SYSTEM
   cp .env.production.example .env
   ```
2. Configure required production variables matching `.env.production.example`:
   ```ini
   APP_ENV=production
   BASE_URL=https://hris.yourdomain.com
   SESSION_COOKIE_SECURE=true
   OTP_PEPPER_SECRET=replace_with_64_hex_chars_from_random_bytes

   DB_DRIVER=mysql
   DB_HOST=db
   DB_PORT=3306
   DB_DATABASE=hris_db
   DB_USERNAME=hris_user
   DB_PASSWORD=your_secure_db_password

   MAIL_DRIVER=smtp
   SMTP_HOST=smtp.sendgrid.net
   SMTP_PORT=587
   SMTP_USERNAME=apikey
   SMTP_PASSWORD=your_sendgrid_api_key
   SMTP_ENCRYPTION=tls
   MAIL_FROM_ADDRESS=noreply@yourdomain.com
   MAIL_FROM_NAME="NEXORA HR"

   WS_HOST=0.0.0.0
   WS_PORT=8090
   WS_PUBLIC_URL=wss://hris.yourdomain.com/ws
   WS_ALLOWED_ORIGINS=https://hris.yourdomain.com
   ```

### 2.3 Starting Services & Verifying Health
```bash
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml ps
```
All production services (`nginx`, `app`, `db`, `realtime`, `scheduler`, `worker`, `nginx-exporter`, `mysqld-exporter`, `prometheus`, `grafana`) should report `healthy` or `running`.

### 2.4 Running Migrations & Bootstrapping Admin
```bash
# Apply all ordered SQL migrations idempotently
docker compose -f docker-compose.prod.yml exec app php bin/migrate.php

# Ensure private non-webroot upload directories are writable by www-data
docker compose -f docker-compose.prod.yml exec app mkdir -p storage/uploads/support_attachments storage/uploads/hr_support_attachments storage/uploads/announcement_attachments storage/uploads/leave_documents storage/uploads/avatars

# Provision initial Administrator (CLI only)
docker compose -f docker-compose.prod.yml exec app php bin/create_admin_user.php
```

---

## 3. Production Cloud VPS Deployment (Ubuntu 24.04 LTS)

### 3.1 Host Preparation
```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx php8.5-fpm php8.5-mysql php8.5-curl php8.5-mbstring php8.5-xml php8.5-zip mysql-server certbot python3-certbot-nginx
```

### 3.2 Web Server Reverse Proxy (Nginx)
Configure `/etc/nginx/sites-available/nexora-hr`:
```nginx
server {
    listen 80;
    server_name hris.yourdomain.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name hris.yourdomain.com;

    ssl_certificate /etc/letsencrypt/live/hris.yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/hris.yourdomain.com/privkey.pem;

    root /var/www/hris/public;
    index index.php index.html;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    # Static Assets Cache
    location /assets/ {
        expires 30d;
        add_header Cache-Control "public, no-transform";
    }

    # Main Application
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP-FPM FastCGI Handler
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # WebSocket Reverse Proxy
    location /ws {
        proxy_pass http://127.0.0.1:8090;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_read_timeout 3600s;
        proxy_send_timeout 3600s;
    }
}
```

### 3.3 Managing Daemons via Systemd

#### Ratchet WebSocket Daemon (`/etc/systemd/system/nexora-websocket.service`)
```ini
[Unit]
Description=NEXORA HR Ratchet WebSocket Server
After=network.target mysql.service

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/hris
ExecStart=/usr/bin/php bin/realtime-server.php
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

#### Transactional Outbox Worker (`/etc/systemd/system/nexora-outbox.service`)
```ini
[Unit]
Description=NEXORA HR Outbox Polling Worker
After=network.target mysql.service

[Service]
Type=simple
User=www-data
WorkingDirectory=/var/www/hris
ExecStart=/usr/bin/php bin/outbox-worker.php
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
```

Enable and start services:
```bash
sudo systemctl daemon-reload
sudo systemctl enable --now nexora-websocket
sudo systemctl enable --now nexora-outbox
```

---

## 4. Backup, Restore & Persistent Volume Safeguards

Automated encrypted/checksummed database backups (`scripts/backup/backup-db.sh`), point-in-time recovery (`scripts/restore/restore-db.sh`), and post-restore smoke testing (`scripts/deploy/smoke-test.sh`) are standardized in **[Backup, Restore & Disaster Recovery Standard](../devops/backup-and-recovery.md)**.

> [!CAUTION]
> The database container stores persistent data in the `hris_db_data` Docker volume. Never run `docker compose down -v` or `docker volume prune` in production, as this permanently destroys database tables.

