# StockifyBD main integration · 6 December 2026

Main started at c094b75. The two unmerged feature branches ended at c541018 (WC-012) and 9ff9d8b (WC-015 with WC-014, WC-030 and WC-031). The second contains the first. Fast-forward integration preserved both histories. GitHub had no open pull requests. The previously closed rollback branches contain intentionally excluded reversions.

TEST-20261206-004 in [the test log](../TEST_LOG.md) gives reproduction commands and outcomes. Local tests used synthetic orders, an offline courier and the existing catalog preview. Real bookings remain disabled and online payments deferred. No database migration or release was performed on any live site. Next authorized development is WC-016 from the integrated main.
