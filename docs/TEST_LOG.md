# Test execution log (append only)

No application tests have been run as of 2026-12-02. Initial kit is documentation only. Do not backfill fictional results.

## Run template

- Run ID: TEST-YYYYMMDD-###
- UTC date/time / executor / ticket:
- Branch, commit (or uncommitted diff), environment and versions:
- Synthetic fixture / mock transport / network restriction:
- Exact command(s), working directory:
- Exit code(s), tests passed/failed/skipped and duration if measured:
- Relevant test IDs from TEST_PLAN:
- Failure details (redacted), blocked/untested scenarios:
- Artifact/evidence path (no secret/customer data):
- External side effects: none / explicitly authorized and recorded:
- Next action:

Append a new run for reruns; retain failed-run evidence. Never paste tokens, live payloads, customer identifiers or private stack traces here.

TEST-20261202-001 / WC-001 / Windows local. From C:\StockifyBD: git rev-parse --show-toplevel initially exited 1 (no Git repository); git init -b main, baseline commit, git switch -c feat/WC-001-local-discovery succeeded. .local/php/php.exe -v, .local/php/php.exe .local/wp-cli.phar --info, and SQLite3::version() reported versions in ARCHITECTURE. Get-NetTCPConnection -LocalPort 8895 -State Listen found loopback only. Get-ChildItem wordpress -Recurse -File | Measure-Object Length -Sum recorded footprint. Discovery only; no order/provider tests or production inspection.

## TEST-20261202-002 / WC-002 first fixture

Codex, 2026-12-02 UTC, baseline 04d118b, Windows/SQLite. Command ./scripts/setup-lab.ps1 from C:\StockifyBD. Exit 0; 9 smoke checks passed, HPOS off. Review found WP-CLI echoed a generated disposable lab credential. Invalidated it in the fixture with wp_set_password using random_bytes, removed the prompting workflow, and tested the corrected installer below. No credential retained in shared records. Earlier WC-001 staged whitespace check reported a trailing blank line in ARCHITECTURE; corrected before final diff validation.

## TEST-20261202-003 / WC-002 corrected build

From C:\StockifyBD, ./scripts/setup-lab.ps1 -LabName wc-lab-clean executed twice (fresh and repeat), exit 0 each. Nine assertions passed on each run. Repeat reported existing active plugin/theme and unchanged options. HPOS disabled on both. No internet needed; the test used only a reserved .invalid HTTP target intercepted before transport and a mock mail invocation returned false. No provider transport or production contact. Scope T-01, partial T-21. Shipping, guest COD checkout, HPOS CRUD, real adapters and all launch/staging tests remain untested.

PHP lint command in README: 10 files passed. git check-ignore -q -- PATH accepted seven ignored samples (.local/salts.php, .local/db/fixture.db, wordpress/wp-config.php, wordpress/wp-content/uploads/sample.webp, wordpress/wp-content/plugins/woocommerce/woocommerce.php, WooCommerce_Codex_Project_Kit/README.md, screenshots/sample.png); git check-ignore -- wordpress/wp-content/mu-plugins/stockifybd-local.php exited 1 as expected. Invoke-WebRequest -UseBasicParsing http://127.0.0.1:8895/ succeeded; response contained three article.tile elements. No real orders, bookings, mail, Meta events or payments.
Final staged diff initially flagged a README trailing blank line. Removed it and reran git diff --cached --check.
