# StockifyBD local development

Read AGENTS.md, the master specification, docs/STATUS.md and docs/TASKS.md first. The active documents live at this repository root. WooCommerce_Codex_Project_Kit/ is the original delivery copy. Git is local to C:\StockifyBD and has no remote.

The existing storefront runs at http://127.0.0.1:8895/ with the project-owned classic theme under wordpress/wp-content/themes/stockifybd. On this machine run `& '.\Start StockifyBD.cmd'` from PowerShell if the port is free. Ctrl+C stops a foreground instance. The runtime, demo DB, media and administrator login are local-only. Do not run the legacy .local install/configure scripts over the demo store.

## Discovery commands

From C:\StockifyBD run `git status -sb`, `git remote -v`, `.local/php/php.exe -v`, `.local/php/php.exe -m`, and `.local/php/php.exe .local/wp-cli.phar --info`. See docs/ARCHITECTURE.md for the observed runtime, footprint and verification limits. Do not use these setup commands on a host containing customer data.

## Offline development lab (WC-002)

Use PowerShell 7, Windows x64 and tar.exe. From the repository root run `./scripts/setup-lab.ps1`. Supply the five pinned official artifacts in the ignored .local/ cache first. Their exact local byte hashes are in scripts/offline-packages.json. The archive inputs are WordPress 7.1.5 (wordpress.org), WooCommerce 11.3.1 and SQLite Database Integration 3.1.3 (downloads.wordpress.org), Windows PHP 8.3.37 NTS VS16 x64 (windows.php.net), and WP-CLI 2.12.0 phar (WP-CLI builds). Use the archive filenames from the manifest. Hashes identify the tested inputs; they do not independently authenticate upstream provenance. No downloads occur during setup.

Setup extracts pinned binaries into .local/wc-lab, creates random local keys and a disposable fixture administrator, provisions a dedicated private SQLite database outside its webroot, activates the existing theme and WooCommerce and runs nine smoke assertions. Running it again preserves the fixture DB and reapplies baseline settings. The optional second fixture is `./scripts/setup-lab.ps1 -LabName wc-lab-clean`. Neither command serves a lab or connects to the demo database. For smoke only, run `.local/wc-lab/php/php.exe .local/wp-cli.phar --path=.local/wc-lab/wordpress eval-file tests/local-smoke.php`.

Lint in PowerShell with `Get-ChildItem scripts,tests,wordpress/wp-content/themes/stockifybd,wordpress/wp-content/mu-plugins -Recurse -Filter *.php | ForEach-Object { & .local/php/php.exe -l $_.FullName; if ($LASTEXITCODE) { throw 'Lint failed' } }`. The local guard intercepts WordPress HTTP and mail; direct sockets or browser scripts are outside those hooks. Keep future provider adapters on WordPress HTTP and explicit mock transports. Release packaging must exclude the local MU guard, lab config, archives, DB, logs and development credentials.
