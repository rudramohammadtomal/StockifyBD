# Current project status

Phase 0, 2026-12-02 UTC. WC-001 and WC-002 are READY_FOR_REVIEW. No ticket has been merged or released. Next development ticket WC-003 covers the commerce plugin, checkout mode and HPOS decision. Verify branch and local claims before editing. No remote is configured; claims are only visible on this machine.

Local branch feat/WC-002-offline-baseline is stacked on feat/WC-001-local-discovery (04d118b); main contains the initial preserved snapshot (2efe59f). Use git log -1 for the current ticket commit. See [handover](handover/20261202-WC-002-local.md) and TEST-20261202-003 in TEST_LOG.md. Local demo still renders three products. Both isolated test DBs are separate from that catalog.

The local environment is verified on SQLite. Representative MariaDB/MySQL, hosting limits, merchant contract, policies, fees and consent remain unverified. Production actions, payment gateways and real courier or Meta traffic remain deferred.
