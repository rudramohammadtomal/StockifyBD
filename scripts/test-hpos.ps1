param([switch]$CheckoutRace,[switch]$Staff,[switch]$Courier,[switch]$Bookings,[switch]$Tracking,[switch]$Polling,[switch]$Pages,[switch]$Finance,[switch]$Seo,[switch]$Shopping,[switch]$ReadmeGallery,[switch]$Media,[switch]$Claims,[switch]$Marketing,[switch]$CampaignReport,[switch]$VariationLinks,[switch]$Feed,[switch]$CachePolicy,[switch]$Recovery,[switch]$EncryptedRecovery,[ValidatePattern('^[0-9a-fA-F]{7,40}$')][string]$BundleCommit,[string]$NginxCacheTest,[switch]$CatalogMigration,[switch]$HomeCollection,[switch]$CollectionDescriptions,[switch]$RetailerRollback)
$ErrorActionPreference = 'Stop'
if ($RetailerRollback -and $CatalogMigration) { throw 'Run the full import and the synthetic copy rollback in separate fixtures.' }
if ($EncryptedRecovery) { $Recovery=$true }
if ($Feed -or $CampaignReport) { $Marketing=$true }
if ($NginxCacheTest) { $CachePolicy=$true }
Set-Location (Join-Path $PSScriptRoot '..')
$root = (Get-Location).Path
$cache = Join-Path $root '.local'
$bin = "$cache/mariadb-11.4.9-winx64/bin"
$php = "$cache/wc-lab/php/php.exe"
if (!(Test-Path "$bin/mariadbd.exe") -or !(Test-Path $php)) { throw 'Prepare the pinned MariaDB package and run setup-lab.ps1 first.' }
$lock = Get-Content scripts/offline-packages.json -Raw | ConvertFrom-Json
foreach ($name in 'wordpress.zip','woocommerce.zip','wp-cli.phar') {
    if ((Get-FileHash "$cache/$name").Hash -ne $lock.$name) { throw "Package mismatch: $name" }
}
$bundlePath = $null
if ($BundleCommit) {
    $report = python scripts/build-review-bundle.py $BundleCommit
    if ($LASTEXITCODE) { throw 'Review bundle failed Git verification' }
    $bundle = $report | ConvertFrom-Json
    $bundlePath = Join-Path "$cache/releases" $bundle.archive
    if ((Get-FileHash -LiteralPath $bundlePath).Hash -ne $bundle.sha256) { throw 'Review bundle checksum mismatch' }
    Write-Output "Verified $($bundle.files) packaged files from $($bundle.commit) with SHA-256 $($bundle.sha256)"
}
$lab = "$cache/hpos-" + [Guid]::NewGuid().ToString('N')
New-Item -ItemType Directory $lab | Out-Null
Set-Content "$lab/fixture-marker" 'stockifybd-wc002-offline-v1'
$site = "$lab/wordpress"
function Run-Wp {
    & $php "$cache/wp-cli.phar" "--path=$site" @args
    if ($LASTEXITCODE) { throw "WP CLI failed: $($args[0]) $($args[1])" }
}
$instance = $null
$rootPassword = [Guid]::NewGuid().ToString('N')
try {
    $listener = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback,0)
    $listener.Start()
    $port = $listener.LocalEndpoint.Port
    $listener.Stop()
    & "$bin/mariadb-install-db.exe" "--datadir=$lab/data" "--port=$port" "--password=$rootPassword" --silent
    if ($LASTEXITCODE) { throw 'Local MariaDB initialization failed' }
    $instance = Start-Process "$bin/mariadbd.exe" -WindowStyle Hidden -WorkingDirectory $lab -ArgumentList @('--no-defaults', "--basedir=$cache/mariadb-11.4.9-winx64","--datadir=$lab/data","--port=$port",'--bind-address=127.0.0.1','--skip-log-bin') -PassThru
    $ready = $false
    for ($n=0; $n -lt 25; $n++) {
        if ($instance.HasExited) { throw 'Owned MariaDB exited early' }
        $socket = Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort $port -State Listen -ErrorAction SilentlyContinue
        if ($socket.OwningProcess -eq $instance.Id) { $ready=$true; break }
        Start-Sleep -Milliseconds 300
    }
    if (!$ready) { throw 'Owned MariaDB did not start' }
    $env:SBD_LAB_DB_PASSWORD = [Guid]::NewGuid().ToString('N')
    $env:SBD_LAB_PORT = $port
    $env:SBD_LAB_SITE = $site
    $env:MYSQL_PWD = $rootPassword
    "CREATE DATABASE stockifybd_hpos_fixture; CREATE USER 'fixture'@'127.0.0.1' IDENTIFIED BY '$env:SBD_LAB_DB_PASSWORD'; GRANT ALL ON stockifybd_hpos_fixture.* TO 'fixture'@'127.0.0.1';" | & "$bin/mariadb.exe" --no-defaults '--host=127.0.0.1' "-P$port" '--user=root'
    if ($LASTEXITCODE) { throw 'Fixture database setup failed' }
    if ($Recovery) {
        "CREATE DATABASE stockifybd_recovery_fixture; GRANT ALL ON stockifybd_recovery_fixture.* TO 'fixture'@'127.0.0.1';" | & "$bin/mariadb.exe" --no-defaults '--host=127.0.0.1' "-P$port" '--user=root'
        if ($LASTEXITCODE) { throw 'Could not prepare the empty recovery destination' }
    }
    Remove-Item Env:MYSQL_PWD
    tar.exe -xf "$cache/wordpress.zip" -C $lab
    if ($LASTEXITCODE) { throw 'WordPress extraction failed' }
    tar.exe -xf "$cache/woocommerce.zip" -C "$site/wp-content/plugins"
    if ($LASTEXITCODE) { throw 'Woo extraction failed' }
    Copy-Item "$cache/wc-lab/keys.php" "$lab/keys.php"
    Copy-Item scripts/hpos-config.php "$site/wp-config.php"
    if ($bundlePath) {
        tar.exe -xf $bundlePath -C $site
        if ($LASTEXITCODE) { throw 'Could not install the verified bundle in the disposable store' }
    } else {
        Copy-Item wordpress/wp-content/themes/stockifybd "$site/wp-content/themes/" -Recurse
        Copy-Item wordpress/wp-content/plugins/stockifybd-commerce "$site/wp-content/plugins/" -Recurse
    }
    New-Item -ItemType Directory "$site/wp-content/mu-plugins" | Out-Null
    Copy-Item wordpress/wp-content/mu-plugins/stockifybd-local.php "$site/wp-content/mu-plugins/"
    & $php scripts/install-fixture.php $lab
    if ($LASTEXITCODE) { throw 'WordPress bootstrap failed' }
    Run-Wp plugin activate woocommerce
    Run-Wp plugin activate stockifybd-commerce
    Run-Wp theme activate stockifybd
    # A new Woo store starts behind a coming-soon page. Guests must reach the loopback fixture.
    Run-Wp option update woocommerce_coming_soon no
    Run-Wp option update woocommerce_currency BDT
    Run-Wp option update woocommerce_custom_orders_table_data_sync_enabled no
    Run-Wp option update woocommerce_custom_orders_table_enabled yes
    Run-Wp eval-file "$root/scripts/configure-local-cod.php"
    Run-Wp eval-file "$root/tests/hpos-commerce.php"
    if ($Courier -or $Bookings -or $Tracking -or $Polling -or $Finance -or $Marketing -or $Recovery -or $ReadmeGallery) {
        if (!$bundlePath) {
            Copy-Item wordpress/wp-content/plugins/stockifybd-courier "$site/wp-content/plugins/" -Recurse
        }
        Run-Wp plugin activate stockifybd-courier
        & $php tests/courier-mode.php
        if ($LASTEXITCODE) { throw 'Courier environment checks failed' }
        if ($Courier) {
            python tests/courier-mock.py
            if ($LASTEXITCODE) { throw 'Mock courier checks failed' }
        }
        if ($Bookings -and $Courier) { throw 'Use separate fixtures for -Bookings and -Courier' }
    }
    if ($Staff -or $Bookings) {
        $env:SBD_TEST_PASSWORD = [Guid]::NewGuid().ToString('N')
        Run-Wp eval-file "$root/scripts/setup-local-delivery.php"
        Run-Wp eval-file "$root/tests/staff-fixture.php"
        if ($Staff) {
            python tests/staff-orders.py
            if ($LASTEXITCODE) { throw 'Staff HTTP checks failed' }
        }
        if ($Bookings) {
            python tests/staff-bookings.py
            if ($LASTEXITCODE) { throw 'WC-010 staff booking checks failed' }
        }
    }
    if ($Marketing) {
        Run-Wp stockifybd courier install
        if (!$bundlePath) {
            Copy-Item wordpress/wp-content/plugins/stockifybd-marketing "$site/wp-content/plugins/" -Recurse
        }
        Copy-Item tests/marketing-settings.php "$site/wp-content/mu-plugins/"
        Run-Wp plugin activate stockifybd-marketing
        Run-Wp stockifybd marketing install
        Run-Wp eval-file "$root/scripts/setup-local-delivery.php"
        if ($Feed) { $env:SBD_TEST_CATALOG_FEED='1' }
        if ($CampaignReport) {
            $env:SBD_TEST_CAMPAIGN_REPORT='1'
            $env:SBD_TEST_PASSWORD=[Guid]::NewGuid().ToString('N')
        }
        $marketingArgs = @()
        if ($CampaignReport -and $NginxCacheTest) { $marketingArgs = @('--campaign-proxy',$NginxCacheTest) }
        python tests/marketing-consent.py @marketingArgs
        if ($LASTEXITCODE) { throw 'Offline marketing and privacy tests failed' }
    }
    if ($VariationLinks) {
        if (!$bundlePath -and !$Marketing) {
            Copy-Item wordpress/wp-content/plugins/stockifybd-marketing "$site/wp-content/plugins/" -Recurse
        }
        Run-Wp eval-file "$root/tests/variation-link-fixture.php"
    }
    if ($CatalogMigration) {
        $staging = Join-Path $lab '.local/catalog-import'
        New-Item -ItemType Directory -Path $staging | Out-Null
        Copy-Item -LiteralPath "$cache/catalog-import/products.csv" -Destination "$staging/products.csv"
        foreach ($phase in 'one-batch','resume','complete-again') {
            & $php -d memory_limit=768M "$cache/wp-cli.phar" "--path=$site" --user=fixture eval-file "$root/scripts/import-local-catalog.php" $phase
            if ($LASTEXITCODE) { throw 'Disposable catalog import failed' }
        }
        Run-Wp eval-file "$root/tests/imported-catalog.php"
    }
    if ($Recovery) {
        Run-Wp stockifybd courier install
        $recoveryArgs = @()
        if ($EncryptedRecovery) { $recoveryArgs += '--encrypted' }
        python tests/offline-recovery.py @recoveryArgs
        if ($LASTEXITCODE) { throw 'Offline recovery drill failed' }
    }
    if ($CachePolicy) {
        $cacheArgs = @()
        if ($NginxCacheTest) { $cacheArgs = @('--nginx',$NginxCacheTest) }
        if ($HomeCollection) { $cacheArgs += '--home-collection' }
        python tests/store-cache.py @cacheArgs
        if ($LASTEXITCODE) { throw 'Store cache policy checks failed' }
    }
    if ($Claims) {
        $env:SBD_TEST_PASSWORD = [Guid]::NewGuid().ToString('N')
        python tests/service-claims.py
        if ($LASTEXITCODE) { throw 'Private service claims checks failed' }
    }
    if ($Finance) {
        $env:SBD_TEST_PASSWORD = [Guid]::NewGuid().ToString('N')
        python tests/cod-finance.py
        if ($LASTEXITCODE) { throw 'Mock COD reconciliation tests failed' }
    }
    if ($RetailerRollback) {
        python tests/retailer-rollback.py
        if ($LASTEXITCODE) { throw 'Retailer rollback drill failed' }
    }
    if ($CollectionDescriptions) {
        Run-Wp eval-file "$root/tests/collection-descriptions-fixture.php" seed
        foreach ($kind in 'brand','category') {
            Run-Wp eval-file "$root/scripts/setup-local-collection-descriptions.php" $kind check
        }
        Run-Wp eval-file "$root/tests/collection-descriptions-fixture.php" empty
        foreach ($kind in 'brand','category') {
            Run-Wp eval-file "$root/scripts/setup-local-collection-descriptions.php" $kind apply
            Run-Wp eval-file "$root/scripts/setup-local-collection-descriptions.php" $kind apply
        }
        Run-Wp eval-file "$root/tests/collection-descriptions-fixture.php" verify
    }
    if ($HomeCollection) { Run-Wp eval-file "$root/tests/home-collection-fixture.php" }
    if ($Media) { Run-Wp eval-file "$root/tests/media-fixture.php" }
    if ($Shopping) {
        node tests/storefront-preview.cjs --account-proof
        if ($LASTEXITCODE) { throw 'Shopping, search or account checks failed' }
    }
    if ($Seo) {
        python tests/seo-discovery.py
        if ($LASTEXITCODE) { throw 'Search discovery HTTP checks failed' }
    }
    if ($Pages) { Run-Wp eval-file "$root/tests/store-pages-fixture.php" }
    if ($Polling) {
        python tests/mock-polling.py
        if ($LASTEXITCODE) { throw 'WC-012 mock polling checks failed' }
    }
    if ($Tracking) {
        $env:SBD_TEST_PASSWORD = [Guid]::NewGuid().ToString('N')
        python tests/tracking-http.py
        if ($LASTEXITCODE) { throw 'WC-011 tracking checks failed' }
    }
    if ($ReadmeGallery) {
        Run-Wp stockifybd courier install
        node tests/storefront-preview.cjs --readme-gallery
        if ($LASTEXITCODE) { throw 'README gallery capture failed' }
    }
    if ($CheckoutRace) {
        Run-Wp eval-file "$root/scripts/setup-local-delivery.php"
        Run-Wp eval-file "$root/tests/cod-reservation-expiry.php"
        Copy-Item tests/cod-race-barrier.php "$site/wp-content/mu-plugins/"
        python tests/cod-race.py
        if ($LASTEXITCODE) { throw 'Concurrent guest checkout tests failed' }
    }
} finally {
    if ($instance -and !$instance.HasExited) {
        $env:MYSQL_PWD=$rootPassword
        & "$bin/mariadb-admin.exe" --no-defaults '--host=127.0.0.1' "-P$port" '--user=root' shutdown
        if (!$instance.WaitForExit(10000)) { $instance.Kill(); $instance.WaitForExit() }
    }
    foreach ($key in 'SBD_TEST_CATALOG_FEED','SBD_TEST_CAMPAIGN_REPORT','SBD_TEST_PASSWORD','MYSQL_PWD','SBD_LAB_SITE','SBD_LAB_PORT','SBD_LAB_DB_PASSWORD') { Remove-Item "Env:$key" -ErrorAction SilentlyContinue }
    # Remove only the newly allocated private test directory after its owned process exits.
    $resolved = (Resolve-Path -LiteralPath $lab).Path
    if ((Split-Path $resolved -Parent) -ne $cache -or (Split-Path $resolved -Leaf) -notmatch '^hpos-[0-9a-f]{32}$') { throw 'Unexpected cleanup path' }
    Remove-Item -LiteralPath $resolved -Recurse -Force
}
