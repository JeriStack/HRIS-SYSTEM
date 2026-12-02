# CI Linting Automation & Code Quality Guide

**Workflow File:** [`.github/workflows/ci.yml`](../../../.github/workflows/ci.yml)

---

## 1. Overview & Quality Gates

The HRIS-SYSTEM CI pipeline automates workflow validation, PHP syntax/style/static analysis, dependency security auditing, PHPUnit testing, non-destructive Terraform IaC verification, Dockerfile linting, and container security scanning on every push and pull request.

```mermaid
flowchart TD
    subgraph CI["GitHub Actions CI Pipeline (.github/workflows/ci.yml)"]
        subgraph Job1["workflow-lint"]
            AL["actionlint\n(GitHub Actions YAML + shellcheck)"]
        end

        subgraph Job2["php-checks & security"]
            PL["PHP Syntax (php -l)"]
            PCS["PHP_CodeSniffer (PSR-12 + baseline)"]
            PS["PHPStan Level 1 (phpstan-baseline.neon)"]
            CA["composer audit (CVE check)"]
            PU["PHPUnit Suite (MySQL 8.0 service)"]
        end

        subgraph Job3["terraform-validation"]
            TF_FMT["terraform fmt -check -recursive"]
            TF_VAL["terraform validate (root, dev, prod)"]
            TFL["TFLint (root, dev, prod via .tflint.hcl)"]
        end

        subgraph Job4["docker-build"]
            HL["Hadolint (Dockerfile + scheduler/Dockerfile)"]
            DB["Docker Buildx (App Image)"]
            TV["Trivy Container Scan"]
        end
    end

    Job1 --> PR_Gate["Pull Request Quality Gate"]
    Job2 --> PR_Gate
    Job3 --> PR_Gate
    Job4 --> PR_Gate
```

---

## 2. Tool Inventory & Configuration Files

| Tool | Scope / Target | Configuration File | Baseline / Policy |
| :--- | :--- | :--- | :--- |
| **PHP_CodeSniffer** | PSR-12 style across `app/`, `core/`, `tests/` | [`phpcs.xml.dist`](../../../phpcs.xml.dist) | [`phpcs-baseline.json`](../../../phpcs-baseline.json) (zero new errors) |
| **PHPStan** | Static analysis (Level 1) across `app/`, `core/` | [`phpstan.neon.dist`](../../../phpstan.neon.dist) | [`phpstan-baseline.neon`](../../../phpstan-baseline.neon) (zero new errors) |
| **Composer Audit** | Known CVE check on `composer.lock` | `composer.lock` | Fails on unpatched security advisories |
| **Terraform + TFLint** | HCL formatting, schema validation & linting across `terraform/`, `environments/dev/`, `environments/prod/` | [`.tflint.hcl`](../../../.tflint.hcl) | `terraform` recommended ruleset; `-backend=false` |
| **Hadolint** | Dockerfile security & best practices (`Dockerfile`, `docker/scheduler/Dockerfile`) | [`.hadolint.yaml`](../../../.hadolint.yaml) | Failure threshold: `error` |
| **actionlint** | Workflow definitions in `.github/workflows/*.yml` | Built-in + shellcheck | Zero syntax/expression errors |

---

## 3. Terraform CI Non-Destructive Safety Principles

The `terraform-validation` job in `.github/workflows/ci.yml` enforces strict CI safety constraints:
1. **Zero Destructive Operations:** CI never executes `terraform apply` or `terraform destroy`.
2. **Backend & Secret Independence:** Initialization uses `terraform init -backend=false` with retry loops on upstream registry downloads, requiring zero cloud credentials or live Docker Engine sockets on runners.
3. **Complete Environment Coverage:** Formatting (`terraform fmt -check -recursive`), schema validation (`terraform validate`), and `tflint --config="$(pwd)/.tflint.hcl"` run across the root module (`terraform/`), `terraform/environments/dev/`, and `terraform/environments/prod/`.

---

## 4. Local Execution Guide

```bash
# PHP Coding Standards (PSR-12 baseline check — fails only on new violations)
composer lint:phpcs-baseline
composer lint:phpcs              # Full report
composer lint:phpcbf             # Auto-fix whitespace/formatting
composer lint:phpcs-generate     # Lower baseline after refactoring

# PHP Static Analysis (PHPStan Level 1)
composer lint:phpstan
composer lint:phpstan-baseline   # Regenerate baseline after cleanup

# Convenience command (PHPCS baseline + PHPStan)
composer lint

# Terraform formatting, validation & TFLint
terraform fmt -check -recursive
terraform -chdir=terraform init -backend=false && terraform -chdir=terraform validate
terraform -chdir=terraform/environments/dev init -backend=false && terraform -chdir=terraform/environments/dev validate
terraform -chdir=terraform/environments/prod init -backend=false && terraform -chdir=terraform/environments/prod validate
tflint --config="$(pwd)/.tflint.hcl" --init
tflint --config="$(pwd)/.tflint.hcl" --chdir=terraform
tflint --config="$(pwd)/.tflint.hcl" --chdir=terraform/environments/dev
tflint --config="$(pwd)/.tflint.hcl" --chdir=terraform/environments/prod

# Hadolint (both Dockerfiles) & actionlint via Docker
docker run --rm -i hadolint/hadolint < Dockerfile
docker run --rm -i hadolint/hadolint < docker/scheduler/Dockerfile
docker run --rm -v "${PWD}:/repo" -w /repo rhysd/actionlint:latest
```

---

## 5. Baseline Management Policy

1. **PHP_CodeSniffer (`phpcs-baseline.json`):** Caps legacy PSR-12 violations per file (currently `230` active errors vs. `259` baseline ceiling). Any new violation in new or modified code fails CI immediately. After fixing legacy errors, run `composer lint:phpcs-generate` to ratchet the baseline downward.
2. **PHPStan (`phpstan-baseline.neon`):** Tracks legacy static-analysis findings so all new PHP code passes Level 1 with zero errors. Re-run `composer lint:phpstan-baseline` whenever legacy entries are resolved.
