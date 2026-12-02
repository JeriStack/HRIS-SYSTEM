# Terraform Infrastructure as Code (IaC) Guide

**Project:** HRIS-SYSTEM — Modular Docker Infrastructure Foundation

---

## 1. Purpose & Architecture Goals

Terraform provides declarative **Infrastructure as Code (IaC)** for the **HRIS-SYSTEM** repository with three core architectural goals:
1. **Modular Encapsulation:** Reusable infrastructure building blocks live under [`terraform/modules/`](modules/) and are composed across root, `dev`, and `prod` environments.
2. **State Continuity:** Declarative `moved` blocks guarantee zero resource recreation when refactoring resource addresses into child modules.
3. **Strict Resource Ownership Boundaries:** Docker Compose manages stateful application, database, and observability containers; Terraform manages isolated declarative networks and sandbox workloads without overlapping ownership.

| Dimension | Docker | Docker Compose | Terraform |
| :--- | :--- | :--- | :--- |
| **Primary Scope** | Container runtime & image builder | Multi-container developer orchestration | Declarative infrastructure lifecycle & provisioning |
| **State Tracking** | Ephemeral daemon state | Live container metadata | Deterministic state file (`terraform.tfstate`) |
| **Portability** | Single host | Single host | Universal (Docker, AWS, GCP, Azure, Kubernetes) |
| **Drift Detection** | None | Container existence only | Plan-time diffing against desired HCL state |

---

## 2. Directory Layout & Reusable Modules

```text
terraform/
├── README.md                        # Authoritative IaC guide
├── .gitignore                       # State & cache exclusions
├── .terraform.lock.hcl              # Pinned provider dependency lock (tracked)
├── versions.tf                      # Terraform CLI (>= 1.5.0) & Docker provider (~> 3.0.2)
├── providers.tf                     # Docker daemon provider config
├── variables.tf                     # Root input variables
├── main.tf                          # Root module composition + declarative moved blocks
├── outputs.tf                       # Root outputs
├── terraform.tfvars.example         # Parameter template
├── modules/
│   ├── network/                     # Reusable Docker bridge network module
│   │   ├── main.tf                  # docker_network.network with environment labels
│   │   ├── variables.tf             # network_name (req), driver ("bridge"), environment ("local")
│   │   └── outputs.tf               # id, name
│   └── sandbox/                     # Reusable isolated container module
│       ├── main.tf                  # docker_image.image & docker_container.container
│       ├── variables.tf             # container_name, image_name ("alpine:3.21.3"), network_name, command, environment
│       └── outputs.tf               # container_id, container_name, image_id, image_name
└── environments/
    ├── dev/                         # Development environment composition
    │   ├── versions.tf, providers.tf, variables.tf, main.tf, outputs.tf, terraform.tfvars.example
    └── prod/                        # Production environment composition
        ├── versions.tf, providers.tf, variables.tf, main.tf, outputs.tf, terraform.tfvars.example
```

*(TFLint rules are centrally configured at the repository root in [`.tflint.hcl`](../.tflint.hcl).)*

### State Migration Strategy (`moved` Blocks)
When root resources were refactored into child modules in [`terraform/main.tf`](main.tf), declarative `moved` blocks preserved resource identity with **0 destructive changes**:
```hcl
moved {
  from = docker_network.test_network
  to   = module.network.docker_network.network
}
moved {
  from = docker_image.test_image
  to   = module.sandbox.docker_image.image
}
moved {
  from = docker_container.test_sandbox
  to   = module.sandbox.docker_container.container
}
```

---

## 3. Prerequisites & Standard Workflow

- **Terraform CLI:** `>= 1.5.0` (`terraform version`)
- **Docker Engine / Desktop:** `>= 4.20.0` (`docker version && docker info`)
- **Provider:** `kreuzwerker/docker` (`~> 3.0.2`, pinned in `.terraform.lock.hcl`)

Run commands from the repository root using `-chdir=` (works identically on Linux, macOS, and Windows):

```bash
# 1. Check canonical formatting across all modules and environments
terraform fmt -check -recursive

# 2. Initialize & validate (root, dev, prod)
terraform -chdir=terraform init -backend=false
terraform -chdir=terraform validate

terraform -chdir=terraform/environments/dev init -backend=false
terraform -chdir=terraform/environments/dev validate

terraform -chdir=terraform/environments/prod init -backend=false
terraform -chdir=terraform/environments/prod validate

# 3. Lint HCL using the root .tflint.hcl config
tflint --config="$(pwd)/.tflint.hcl" --init
tflint --config="$(pwd)/.tflint.hcl" --chdir=terraform
tflint --config="$(pwd)/.tflint.hcl" --chdir=terraform/environments/dev
tflint --config="$(pwd)/.tflint.hcl" --chdir=terraform/environments/prod

# 4. Preview, apply, inspect, and clean up (local Docker engine running)
terraform -chdir=terraform init
terraform -chdir=terraform plan
terraform -chdir=terraform apply
terraform -chdir=terraform output
terraform -chdir=terraform destroy
```

*(Convenience target from repo root: `make tf-validate`.)*

---

## 4. Resource Ownership & Opt-In Nginx Hybrid Integration

| Resource Tier | Components | Owner | Protection Policy |
| :--- | :--- | :--- | :--- |
| **Application & Data** | `hris_nginx`, `hris_app`, `hris_realtime`, `hris_scheduler`, `hris_worker`, `hris_db`, `hris_db_data` | **Docker Compose** | Never managed or destroyed by Terraform |
| **Observability & Dev** | Prometheus, Grafana, Exporters, Mailpit, Swagger UI, phpMyAdmin | **Docker Compose** | Persistent volumes remain Compose-owned |
| **IaC Sandbox Modules** | `hris_tf_test_network`, `hris_tf_test_sandbox` | **Terraform** | Zero host ports published; isolated bridge network |

### Opt-In Nginx Integration (`attach_to_hris_network=true`)
By default, the sandbox stays isolated on `hris_tf_test_network`. Setting `-var attach_to_hris_network=true`:
1. Looks up Compose's `hris_network` read-only via `data "docker_network"` and attaches the sandbox as DNS alias `tf-sandbox` (`terraform destroy` leaves `hris_network` untouched).
2. Runs a static busybox `httpd` responder on port `8081` as user `nobody`.
3. `docker/nginx/default.conf` proxies `/terraform-sandbox/` to `http://tf-sandbox:8081` (loopback/private ranges only; production `nginx.prod.conf` is untouched).

```bash
docker compose up -d
terraform -chdir=terraform apply -var attach_to_hris_network=true
curl http://localhost:8080/terraform-sandbox/   # -> "hris terraform sandbox ok"
```

> **Security Note:** Attaching connects the sandbox to `hris_network`. Keep `attach_to_hris_network=false` unless actively testing this integration, and do not enable it simultaneously in both root and `environments/dev`.

---

## 5. Docker Provider Troubleshooting & State Hygiene

- **Windows Named Pipe (`npipe:////./pipe/docker_engine`):** If `open //./pipe/docker_engine: The system cannot find the file specified` occurs, verify Docker Desktop is running (`docker ps`). Alternative Desktop context pipe: `npipe:////./pipe/dockerDesktopLinuxEngine`.
- **Provider Mirror Timeout:** Retry `terraform init` (CI retries up to 5 times).
- **Never Commit State Files:** `terraform.tfstate*` is excluded by both root `.gitignore` and `terraform/.gitignore`. Always track `.terraform.lock.hcl`. Never hardcode secrets in `.tf`/`.tfvars`; use `TF_VAR_*` environment variables or a secret manager.
- **CI Integration:** Automated `fmt`, `validate`, and `tflint` checks run on every PR in `.github/workflows/ci.yml` (see [CI Linting Automation](../docs/03-operations/devops/ci-linting-automation.md)).
- **Future Evolution:** Migrate local state to a remote backend (S3/GCS/Terraform Cloud) with state locking before managing shared staging/production cloud infrastructure.
