# AGENTS.md — Rules for every coding agent and collaborator

Applies to the entire repository unless a more specific nested AGENTS.md adds compatible restrictions. These rules apply to Codex, other GPTs and humans. No agent may weaken owner-approved platform, cost, privacy or production constraints without an approved decision record.

## Read before editing

1. `ECOMMERCE_CODEX_BUILD_GUIDE.md` — authoritative product requirements.
2. `docs/STATUS.md` — current phase, last verified state, blockers and active work.
3. `docs/TASKS.md` — claim one ticket or coordinate dependencies.
4. `docs/ARCHITECTURE.md`, `docs/INTEGRATIONS.md`, `docs/COST_REGISTER.md` — implementation boundaries and contracts.
5. Latest relevant entries in `docs/DEV_LOG.md`, `docs/TEST_LOG.md`, `docs/CHANGELOG.md`, and `docs/handover/`.
6. Inspect Git status, branch, current commit, diffs and existing files. Never assume an empty repository or a clean worktree. Do not undo others' uncommitted work.

## Non-negotiable requirements

- WordPress + free WooCommerce core; original project-owned theme and plugins. Use Woo APIs for products/orders/stock; HPOS compatibility required. Never modify vendor/core files or add a separate commerce engine.
- Native COD launch; online payment gateway deferred. Native Steadfast booking/tracking with mocks and capability-based real adapter. No invented API fields or simulated courier movement. SEO/GEO, custom error pages, low inode footprint, performance and access control are mandatory.
- No required subscription, paid quota, paid API or paid plugin beyond hosting. Owner approval required for any cost, including a one-time purchase. Record all candidates and license terms in cost register. Do not install nulled software. Free tiers are optional and must have a safe off switch.
- Local/staging synthetic data and mock transport by default. No production deployments, credentials, real bookings, returns/pickups, payments, messages, live Meta events, DNS changes, live database modifications or imports without explicit owner authorization. No customer PII or secret values in shared files, prompts, Git, logs or screenshots. Report missing access instead of guessing.
- Never use raw order-table reads/writes instead of Woo CRUD. Validate, sanitize, escape, capability-check and test every new route and action. Nonce is not authentication. Use secure ownership verification and private/no-store tracking results. No scrape/proxy of carrier website.
- Never claim a test was run, an API verified, a commit created or deployment succeeded without evidence. Do not mark unimplemented work complete.

## Collaboration workflow

- Begin from current main or the team's designated base branch. Fetch only if repo/network access is configured and permitted; inspect branch and current changes. Do not force reset, rebase shared branches, or force push. Use a separate branch/worktree per ticket; naming `feat/WC-###-short-name`, `fix/WC-###-short-name` or `docs/WC-###-short-name`.
- Claim a ticket in TASKS.md with agent/person label, branch, UTC timestamp, base commit and scope. Coordinate overlapping files with other contributors before touching them. Commit/push the claim when authorized; a local-only claim is not visible to other members. If no shared remote access, tell the team lead and do not assume exclusive ownership. Do not silently take an IN_PROGRESS ticket; use a handover or an owner-approved transfer.
- Keep changes small. Review diff and existing conventions; preserve compatibility and tests. Record changed requirements in an ADR; owner resolves conflicting scope or cost decisions. If blocked, set BLOCKED, give exact missing evidence, and leave safe continuation instructions.
- Update STATUS with current overall state; add an append-only DEV_LOG entry and TEST_LOG run; update ticket evidence and changelog where behavior changes. Write a handover file under `docs/handover/` for incomplete work, cross-agent transfer or milestone. Keep all records factual and redacted. Do not rewrite another agent's log entry; append correction. Use a separate handover file per session to reduce merge conflicts.
- Before committing, inspect staged changes, confirm no secrets/customer data or generated bloat, and include ticket ID in commit message. Do not commit unrelated changes. Push/merge only when authorized; use review for shared interfaces, schema and production changes. Link actual commit/PR when available (otherwise `not committed`/`not pushed`).
- Definition of DONE: code implemented, required tests actually executed and passing or explicit noncritical exception approved, evidence and acceptance criteria recorded, docs/version/cost impacts updated, reviewed, merged into designated integration branch. A feature can be READY_FOR_REVIEW before merge. Production acceptance is separate. Critical security/checkout/stock/courier tests cannot be waived casually.

## Testing and reporting

Use documented local commands in README after environment discovery. Do not invent commands or passing results. At start run relevant baseline; at end run targeted tests and required regression. Log command, versions, environment, exit code, counts, failures and skipped cases. Include concurrency and negative tests for booking, webhook, stock, tracking access and CAPI deduplication. External network denied for mock tests. Avoid real data and destructive tests outside isolated DB. Never run migrations against unknown database.

## At session end

Report: ticket, branch/base/current commit, implementation summary, changed files, exact commands and actual outcomes, unresolved issues, cost/security/migration impact, whether external calls or live changes occurred, and next task. Update repository records even if incomplete. If token/session limits approach, prioritize a safe stopping point and handover over starting another feature.
