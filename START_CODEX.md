# Initial Codex prompt

Copy the following prompt into Codex while the intended repository is open. It assumes this Markdown kit has been copied into the repository root.

---

Act as the lead WordPress/WooCommerce engineer, security engineer and QA lead for this project. Read AGENTS.md, ECOMMERCE_CODEX_BUILD_GUIDE.md, README.md, docs/STATUS.md, docs/TASKS.md, docs/ARCHITECTURE.md, docs/INTEGRATIONS.md, docs/COST_REGISTER.md and the latest handover before touching any files.

Fixed decisions: WordPress plus free WooCommerce, original custom theme, custom pages, project-owned modular plugins, native COD, optional future payment gateway (do not build it now), native Steadfast shipment tracking timeline and official link fallback, Meta Pixel/Conversions API with consent and deduplication, SEO/GEO, real custom error pages and strict inode/disk efficiency. No mandatory paid software, subscription, metered service or paid dependency other than existing hosting; any one-time purchase requires my approval. Use existing hosting resources and free/open-source code. Do not invent courier API contracts, tracking events or legal/business policies.

Begin WC-001. Inspect repository, environment, versions, Git state and available tools, without modifying production. Record observations and assumptions, choose a compatible local WordPress/WooCommerce setup, document exact reproducible commands, choose a lightweight theme approach, inspect any existing code, and create a safe branch/claim. Do not overwrite existing work. Establish mock-only local development with synthetic data and no live external calls. If the repository is empty, scaffold the first testable local setup; otherwise adapt to the existing structure. Then start the next unblocked small ticket, working toward product browsing, guest COD checkout, staff confirmation, mock Steadfast booking and a native tracking timeline. Do not attempt all phases at once.

Keep AGENTS.md and every relevant project record current, including task ownership, status, dev log, test log, cost register, decisions, changelog and handovers. Document exactly which commands ran and actual outcomes; do not mark future or skipped tests as passed. Use WooCommerce CRUD and test HPOS compatibility. No production DB changes, DNS changes, deployment, real parcel bookings, messages, ad events, payments, secret exposure or paid dependency activation without explicit approval. If a task is blocked, implement a safe mock or mark it blocked rather than guessing.

At the end of this session, leave a clear commit/diff and an honest handover with implemented features, test evidence, remaining work, blockers, cost/security impacts and the next ticket. Start the implementation now; do not merely repeat the specification.

---

For a subsequent agent, replace the kickoff text with: `Read AGENTS.md, docs/STATUS.md, docs/TASKS.md and the latest handover. Inspect current Git state, take the next available authorized ticket, preserve all other work, run relevant tests and update the tracking files. Never assume the earlier chat is available.`
