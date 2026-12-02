# Bangladesh WooCommerce project — collaboration starter kit

This folder is a documentation-only project seed prepared on 2026-12-02. It is not yet a WordPress site, a tested integration, or a deployment. It replaces the earlier framework-neutral guide. All included files are UTF-8 Markdown.

## Start here

1. Back up and inspect any existing project repository. Extract the kit, then copy the files into the **root of the intended Git project**, merging existing documentation rather than overwriting it. Keep the `docs/` hierarchy intact. If there is no repo, create one privately and place this kit in it. Do not upload this folder into a public WordPress web root.
2. Open that repository in Codex. Use the prompt in [START_CODEX.md](START_CODEX.md). The agent should read [AGENTS.md](AGENTS.md), the [master specification](ECOMMERCE_CODEX_BUILD_GUIDE.md), [current status](docs/STATUS.md) and [task board](docs/TASKS.md).
3. The first task is WC-001, repository/environment discovery. Codex must populate actual local setup and test commands in this README after inspection. No real provider credentials are required for the first stages.
4. Commit the docs to the shared repository once reviewed. Everyone uses the same repository as the source of truth. Sharing a ChatGPT workspace alone does not sync files or automatically coordinate work; teammates need access to the same Git repo and must follow AGENTS.md. Never commit passwords, live DB dumps, uploads or customer records.

## Folder map

| File | Purpose |
| --- | --- |
| `ECOMMERCE_CODEX_BUILD_GUIDE.md` | Full product specification, architecture constraints, features, Steadfast, Meta, SEO/GEO, inode budgets, acceptance gates |
| `AGENTS.md` | Persistent rules read by coding agents |
| `START_CODEX.md` | Copy-ready kickoff prompt |
| `docs/STATUS.md` | Current state, verified progress and next ticket |
| `docs/TASKS.md` | Ordered backlog, ownership, acceptance criteria |
| `docs/DEV_LOG.md` | Append-only work/session log |
| `docs/CHANGELOG.md` | User-visible/release changes |
| `docs/TEST_PLAN.md` | Required tests and release gates |
| `docs/TEST_LOG.md` | Actual test execution evidence |
| `docs/ARCHITECTURE.md` | Decisions, boundaries, schema and environment inventory |
| `docs/INTEGRATIONS.md` | Verified API contracts, credential names and mock policies |
| `docs/COST_REGISTER.md` | License and cost approval ledger |
| `docs/DEPLOYMENT.md` | Environment, deployment, restore and release runbook |
| `docs/decisions/ADR-0001-platform-and-cost.md` | Initial owner-directed architecture decision |
| `docs/decisions/TEMPLATE.md` | New architecture decision template |
| `docs/handover/TEMPLATE.md` | Session transfer template |
| `docs/handover/0000-initial-handover.md` | Starting handover; nothing implemented yet |

## Environment and commands (populate during WC-001)

| Item | Observed value |
| --- | --- |
| Repository path / remote | Not inspected |
| Git base branch and commit | Not inspected |
| OS / PHP / extensions | Not inspected |
| WordPress / WooCommerce versions | Not installed or verified by this kit |
| DB version / local DB name | Not inspected; do not include password |
| WP-CLI / composer / JS tooling | Not inspected |
| Hosting quota / inode count | Not inspected |
| Local start / stop | TBD after inspection |
| Setup / migrations / fixtures | TBD after inspection |
| Tests / lint / build | TBD after inspection |

Do not copy generic shell commands into production. Codex must document exact, reproducible commands for the selected environment (Windows, Linux, containers or existing stack), including where to run them, prerequisites, mock config and cleanup. A minimal local setup should not require a paid service.

## Git ignore guidance (merge into existing `.gitignore`, not blindly replace)

Keep credentials/config with real secrets, `.env` (except a placeholder example), local DB dumps, backups, uploads, private logs, temporary caches, local IDE files, WordPress core/vendor installation copies, `node_modules/`, test output with private data and development-only artifacts out of Git. Track custom themes/plugins, source, required build definitions/lockfiles, tests, synthetic fixtures, docs and necessary deployable assets according to the chosen packaging strategy. Ensure ignored paths do not hide required custom code. Keep Git and docs outside the public document root.
