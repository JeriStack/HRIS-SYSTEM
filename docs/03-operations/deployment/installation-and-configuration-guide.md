# NEXORA HR — Installation, Configuration & Local Development Guide

**Project:** NEXORA HR — Human Resource Information System  
**Tagline:** People. Processes. Progress.  
**Status:** Verified on Windows 11 (XAMPP & Docker Desktop), macOS, and Ubuntu 24.04 LTS

> For production VPS host hardening and live deployment, see [vps-provisioning.md](../devops/vps-provisioning.md) and [deployment-guide.md](deployment-guide.md).

---

## 1. Verified System Requirements

| Requirement | Minimum / Verified Specification | Purpose |
| :--- | :--- | :--- |
| **Operating System** | Windows 11 (64-bit), macOS 13+, or Ubuntu 22.04 / 24.04 LTS | Host operating system |
| **PHP Runtime** | PHP `8.2` – `8.5` (Verified on **PHP `8.5`**) | Core application, WebSocket daemon, Queue Worker, and CLI Kernel |
| **Required PHP Extensions** | `pdo_mysql`, `mbstring`, `openssl`, `json`, `ctype`, `filter`, `sockets` | Database connectivity, AES-256-GCM encryption, HMAC-SHA256 OTP peppering, Ratchet WebSockets |
| **Dependency Manager** | Composer `2.6+` | PSR-4 autoloading and dependencies (`phpmailer`, `phpdotenv`, `ratchet`, `swagger-php`) |
| **Database Engine** | MySQL `8.0+` (`InnoDB`, `utf8mb4_unicode_ci`) | Transactional persistence (50 tables), row-level locking, Outbox & Jobs queue |
| **Container Runtime (Recommended)** | Docker Engine `24.0+` & Docker Compose `v2.20+` | 13-service orchestrated stack (`docker-compose.yml`) |
| **Version Control** | Git `2.40+` | Source control and CI hooks |
| **Web Browser** | Chrome, Brave, Edge, or Firefox (modern ES6+ & WebSocket support) | Client UI & Selenium E2E automation |

---

## 2. Option A: Docker Compose Installation (Recommended)

`docker-compose.yml` orchestrates all **13 services** (`nginx`, `app`, `realtime`, `scheduler`, `worker`, `db`, `phpmyadmin`, `nginx-exporter`, `mysqld-exporter`, `prometheus`, `grafana`, `swagger-ui`, `mailpit`) on an isolated bridge network (`hris_network`).

### Step 1: Clone the Repository & Prepare Environment
```bash
git clone https://github.com/JeriStack/HRIS-SYSTEM.git
cd HRIS-SYSTEM
cp .env.example .env
```

Generate a cryptographic `OTP_PEPPER_SECRET` (minimum 16 characters) and set it in `.env`:
```bash
php -r "echo 'OTP_PEPPER_SECRET=' . bin2hex(random_bytes(32)) . PHP_EOL;"
```

### Step 2: Build and Start the Multi-Container Stack
```bash
docker compose up -d --build
docker compose ps
```

### Step 3: Initialize Database Schema & Run Migrations
On first startup, `hris_db` automatically executes `docker/mysql/init/` scripts (`01-schema.sql`, `02-seed.sql`, `03-create-exporter.sql`). Run the idempotent migration runner to confirm all 17 incremental migrations in `database/migrations/` are applied:
```bash
docker compose exec app php bin/migrate.php
```

### Step 4: Provision the Initial Administrator Securely (CLI Only)
Public Administrator registration is prohibited. Bootstrap the initial Administrator account via CLI:
```bash
docker compose exec app php bin/create_admin_user.php \
  --email="admin@company.local" \
  --username="admin.nexora" \
  --first-name="System" \
  --last-name="Administrator" \
  --password="ChangeMeImmediately!2026"
```
*(Pass `--force` only if an active Administrator already exists and you intentionally want to add another via CLI.)*

### Step 5: Verify Application & Service Endpoints

| Service | URL | Expected | Purpose |
| :--- | :--- | :---: | :--- |
| **NEXORA HR Web Portal** | `http://localhost:8080/` | `HTTP 200` | Landing page & portal entry |
| **Authentication Portal** | `http://localhost:8080/login` | `HTTP 200` | Sign-in & MFA challenge |
| **Health Diagnostics** | `http://localhost:8080/health` | `HTTP 200` | App & MySQL latency probe |
| **REST Health API** | `http://localhost:8080/api/v1/health` | `HTTP 200` | JSON health probe |
| **Mailpit (Local OTP Inbox)** | `http://localhost:8025/` | `HTTP 200` | Captures local 2FA OTP & notification emails |
| **Swagger UI (OpenAPI 3.0)** | `http://localhost:8083/` (or `:8080/docs`) | `HTTP 200` | Interactive REST API v1 explorer |
| **phpMyAdmin** | `http://localhost:8081/` | `HTTP 200` | MySQL administration UI |
| **Prometheus** | `http://localhost:9090/-/healthy` | `HTTP 200` | Metrics scraping & alert rules |
| **Grafana Dashboards** | `http://localhost:3100/` | `HTTP 200/302` | 5 provisioned observability dashboards |

---

## 3. Option B: Native Windows (XAMPP) / Linux Host Installation

### Step 1: Install Composer Dependencies
```bash
composer install
```

### Step 2: Configure `.env` for Local MySQL
Copy `.env.example` to `.env` and adjust `BASE_URL` and database settings for your local host:
```ini
APP_NAME="NEXORA HR"
APP_ENV=development
BASE_URL="http://localhost/HRIS-SYSTEM/public"
TIMEZONE="Asia/Manila"
SESSION_LIFETIME=1800

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hris_db
DB_USERNAME=root
DB_PASSWORD=
DB_CHARSET=utf8mb4

OTP_PEPPER_SECRET=replace_with_64_hex_chars_from_random_bytes
```

### Step 3: Create the Database, Import Schema & Run Migrations
```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS hris_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root hris_db < database/schema.sql
php bin/migrate.php
```

### Step 4: Provision the Initial Administrator
```bash
php bin/create_admin_user.php
```

### Step 5: Start Background Daemons (WebSocket, Queue Worker & Scheduler)
```bash
# 1. Ratchet Real-Time WebSocket Server (:8090)
php bin/realtime-server.php

# 2. Asynchronous MySQL Queue Worker
php bin/queue-worker.php --sleep=2 --lease=300 --max-runtime=3600

# 3. Scheduled Tasks (invoke via cron every minute in production)
php bin/console schedule:run
```

---

## 4. Day-to-Day Development & Quality Gate Commands

### Live Container Operations
```bash
# Tail logs by service
docker compose logs -f app
docker compose logs -f nginx
docker compose logs -f realtime
docker compose logs -f worker
docker compose logs -f scheduler

# Hot-reload Nginx after editing docker/nginx/default.conf
docker exec hris_nginx nginx -t && docker exec hris_nginx nginx -s reload

# Open MySQL CLI inside the database container
docker compose exec db mysql -u hris_user -phris_password hris_db
```

### Automated Tests & Static Analysis
```bash
# 1. Create & load the isolated test database (hris_test)
mysql -u root -e "CREATE DATABASE IF NOT EXISTS hris_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root hris_test < database/schema.sql

# 2. Run the full PHPUnit suite
vendor/bin/phpunit

# 3. Run PSR-12 coding standards baseline & PHPStan Level 1
composer lint
# (Or individually: php bin/check-phpcs-baseline.php && vendor/bin/phpstan analyse --memory-limit=1G)

# 4. Run Terraform validation (see terraform/README.md for full IaC workflow)
make tf-validate
```
