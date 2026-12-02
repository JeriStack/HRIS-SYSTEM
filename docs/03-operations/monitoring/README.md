# NEXORA HR — Observability & Monitoring Stack

NEXORA HR ships a pull-based **Prometheus + Grafana** observability stack wired into `docker-compose.yml` to monitor Nginx traffic, PHP application telemetry, and MySQL 8.0 InnoDB performance.

---

## 1. Quick Access Endpoints

| Service | Host URL | Internal Container Target | Notes |
| :--- | :--- | :--- | :--- |
| **Grafana Dashboards** | `http://localhost:3100` | `grafana:3000` | 5 auto-provisioned dashboards (`admin` / `admin` in dev) |
| **Prometheus UI & PromQL** | `http://localhost:9090` | `prometheus:9090` | Scrape interval `15s`; hot-reload enabled (`--web.enable-lifecycle`) |
| **App Metrics (`/metrics`)** | `http://localhost:8080/metrics` | `app:80/metrics` | PHP runtime memory, DB latency, and HRIS domain counters |
| **Nginx Exporter** | Internal (`hris_network`) | `nginx-exporter:9113` | Scrapes `http://nginx:8082/stub_status` (internal port `8082`) |
| **MySQL Exporter** | Internal (`hris_network`) | `mysqld-exporter:9104` | Least-privilege credentials mounted via `docker/mysql/my-exporter.cnf` |

---

## 2. Telemetry Architecture

```mermaid
flowchart LR
    Nginx["hris_nginx\n(:8082/stub_status)"] --> NginxExp["nginx-exporter\n(:9113)"]
    MySQL["hris_db (MySQL 8.0)\n(my-exporter.cnf)"] --> MysqlExp["mysqld-exporter\n(:9104)"]
    App["hris_app (Apache + PHP 8.5)\n(/metrics)"] --> Prom["Prometheus (:9090)\nTSDB + alert_rules.yml"]
    NginxExp --> Prom
    MysqlExp --> Prom
    Prom --> Grafana["Grafana (:3100)\n5 Provisioned Dashboards"]
```

- **App Runtime:** `hris_app` runs `php:8.5-apache` (`mod_php`/Apache, not PHP-FPM) and exposes `/metrics` via `HomeController::metrics()`.
- **Internal Segmentation:** `nginx-exporter` (`:9113`), `mysqld-exporter` (`:9104`), and Nginx `/stub_status` (`:8082`) stay isolated on `hris_network` and are not exposed on public host ports.
- **Persistence:** Time-series history and dashboard state persist across restarts in Docker volumes `prometheus_data` and `grafana_data`.

---

## 3. Prometheus Scrape Targets & Alert Rules

Configuration lives in [`docker/prometheus/prometheus.yml`](../../../docker/prometheus/prometheus.yml) with alerting rules in [`docker/prometheus/alert_rules.yml`](../../../docker/prometheus/alert_rules.yml):

| Job Name | Target | Metrics Path | Purpose |
| :--- | :--- | :--- | :--- |
| `prometheus` | `localhost:9090` | `/metrics` | Prometheus self-telemetry |
| `nginx` | `nginx-exporter:9113` | `/metrics` | Active connections, request throughput, reading/writing/waiting states |
| `mysql` | `mysqld-exporter:9104` | `/metrics` | QPS, InnoDB buffer pool hit ratio, connected threads, slow queries |
| `hris-app` | `app:80` | `/metrics` | `hris_app_up`, `hris_app_database_connected`, `hris_app_database_latency_seconds`, `hris_app_memory_bytes`, `hris_workforce_total_employees`, `hris_leave_pending_requests` |

### Hot-Reload & Verification Commands
```bash
# Hot-reload Prometheus after editing prometheus.yml or alert_rules.yml (zero downtime)
curl -X POST http://localhost:9090/-/reload

# Verify all 4 scrape targets are UP
curl -s http://localhost:9090/api/v1/targets

# Query application health metric via PromQL API
curl -s "http://localhost:9090/api/v1/query?query=hris_app_up"

# Inspect raw PHP application metrics
curl -s http://localhost:8080/metrics
```

---

## 4. Related Guides

- **[Grafana Provisioning & Dashboards Catalog](grafana-dashboards.md)** — File-based provisioning and PromQL panel catalog for all 5 dashboards.
- **[Operational Troubleshooting Runbook](../troubleshooting.md)** — Section 2.5 covers Prometheus target failures, `/metrics` 404/500 errors, Grafana datasource UID issues, exporter checks (`:8082/stub_status` and `my-exporter.cnf`), and "No Data" diagnostics.
