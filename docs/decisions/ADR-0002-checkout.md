
# ADR-0002 — Classic COD checkout

WC-003 implementation decision, pending branch review. Use Woo's classic cart and checkout shortcodes with native COD for the first store. This lets WC-006 extend standard server-side fields and validation. Woo owns totals and order persistence. The plugin supplies new-page defaults; local provisioning explicitly assigns pages without editing merchant text. The existing theme stays presentation-only. No compatibility claim for Checkout Blocks. Revisit Blocks only with Store API field, validation and checkout parity tests. Do not switch an existing order store during plugin activation. Only the disposable MariaDB harness selects HPOS. No paid software or schema migration.
