# StockifyBD local development

Read AGENTS.md, the master specification, docs/STATUS.md and docs/TASKS.md first. The active documents live at this repository root. WooCommerce_Codex_Project_Kit/ is the original delivery copy. Git is local to C:\StockifyBD and has no remote.

The existing storefront runs at http://127.0.0.1:8895/ with the project-owned classic theme under wordpress/wp-content/themes/stockifybd. On this machine run `& '.\Start StockifyBD.cmd'` from PowerShell if the port is free. Ctrl+C stops a foreground instance. The runtime, demo DB, media and administrator login are local-only. Do not run the legacy .local install/configure scripts over the demo store.

## Discovery commands

From C:\StockifyBD run `git status -sb`, `git remote -v`, `.local/php/php.exe -v`, `.local/php/php.exe -m`, and `.local/php/php.exe .local/wp-cli.phar --info`. See docs/ARCHITECTURE.md for the observed runtime, footprint and verification limits. Do not use these setup commands on a host containing customer data.
