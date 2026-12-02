# NEXORA HR — Visual Evidence & Application Screenshots Catalog

**Project:** NEXORA HR — Human Resource Information System  
**Tagline:** People. Processes. Progress.

---

## 1. Verified Visual Artifacts Currently in Repository

### Application Portal Screenshots (`docs/screenshots/`)
| Role / Portal | File Path | Description |
| :--- | :--- | :--- |
| **Administrator Portal** | [`admin/admin-portal-login.png`](admin/admin-portal-login.png) | Administrator authentication portal (`/admin/login`) |
| **HR Officer Portal** | [`hr/hr-portal-login.png`](hr/hr-portal-login.png) | HR Officer authentication portal (`/hr/login`) |
| **Employee Portal** | [`employee/employee-portal-login.png`](employee/employee-portal-login.png) | Employee Self-Service authentication portal (`/employee/login`) |

### Empirical DSA Benchmark Charts (`benchmarks/results/graphs/`)
Generated programmatically by `php benchmarks/run.php` (stored canonically in `benchmarks/results/graphs/` to avoid duplicate copies):
- [`chart_search_execution_time.svg`](../../benchmarks/results/graphs/chart_search_execution_time.svg) — Linear Search $O(n)$ vs. Binary Search $O(\log n)$ scaling across $N = 10 \dots 10{,}000$.
- [`chart_sorting_execution_time.svg`](../../benchmarks/results/graphs/chart_sorting_execution_time.svg) — Bubble, Selection, Insertion, Merge, and Quick Sort runtime curves.
- [`chart_sorting_arrangements.svg`](../../benchmarks/results/graphs/chart_sorting_arrangements.svg) — Arrangement sensitivity across Random, Sorted, Reverse-Sorted, and Nearly-Sorted inputs.

---

## 2. Capturing Additional Visual Evidence

To add authenticated dashboard or workflow screenshots for defense decks or manuals:
1. Start the local stack (`docker compose up -d`) and verify `http://localhost:8080`.
2. Capture desktop (`1440×900`) PNG screenshots of the target workflows and place them under the corresponding role folder (`docs/screenshots/admin/`, `docs/screenshots/hr/`, `docs/screenshots/employee/`).
3. Update the table in Section 1 above once new files are committed.

> **Note on Selenium E2E Screenshots:** Running `pytest` under `e2e-tests/` writes **failure diagnostic screenshots** to `e2e-tests/screenshots/` (git-ignored) and does not overwrite files in `docs/screenshots/`. See [`e2e-tests/README.md`](../../e2e-tests/README.md).
