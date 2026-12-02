param([ValidateSet('wc-lab','wc-lab-clean')][string]$LabName = 'wc-lab')
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$root = (Get-Location).Path
$cache = Join-Path $root '.local'
$lab = Join-Path $cache $LabName
$site = Join-Path $lab 'wordpress'
$packages = Get-Content scripts/offline-packages.json -Raw | ConvertFrom-Json
foreach ($p in $packages.PSObject.Properties) {
    if ((Get-FileHash (Join-Path $cache $p.Name)).Hash -ne $p.Value) { throw "Package mismatch: $($p.Name)" }
}
function Expand-Package($name, $destination) {
    New-Item -ItemType Directory -Force $destination | Out-Null
    tar.exe -xf (Join-Path $cache $name) -C $destination
    if ($LASTEXITCODE) { throw "Extraction failed: $name" }
}
if (!(Test-Path $lab)) {
    New-Item -ItemType Directory $lab | Out-Null
    Set-Content (Join-Path $lab 'fixture-marker') 'stockifybd-wc002-offline-v1'
}
if ((Get-Content (Join-Path $lab 'fixture-marker') -Raw).Trim() -ne 'stockifybd-wc002-offline-v1') { throw 'Unrecognized lab' }
if (!(Test-Path "$lab/packages-ready")) {
    Expand-Package 'php.zip' "$lab/php"
    Expand-Package 'wordpress.zip' $lab
    Expand-Package 'woocommerce.zip' "$site/wp-content/plugins"
    Expand-Package 'sqlite.zip' "$site/wp-content/plugins"
    Copy-Item "$site/wp-content/plugins/sqlite-database-integration/db.copy" "$site/wp-content/db.php"
    New-Item -ItemType File "$lab/packages-ready" | Out-Null
}
$php = "$lab/php/php.exe"
$extensions = 'pdo_sqlite','sqlite3','mysqli','mbstring','intl','gd','zip','openssl','fileinfo','curl'
$ini = @("extension_dir=$lab/php/ext", 'memory_limit=512M', 'date.timezone=UTC') + ($extensions | ForEach-Object { "extension=$_" })
$ini | Set-Content -Encoding ascii "$lab/php/php.ini"
New-Item -ItemType Directory -Force "$lab/db","$site/wp-content/mu-plugins" | Out-Null
if (!(Test-Path "$lab/keys.php")) {
    & $php -r 'echo "<?php\n"; foreach (["AUTH_KEY","SECURE_AUTH_KEY","LOGGED_IN_KEY","NONCE_KEY","AUTH_SALT","SECURE_AUTH_SALT","LOGGED_IN_SALT","NONCE_SALT"] as $k) printf("define(%s,%s);\n",var_export($k,true),var_export(bin2hex(random_bytes(32)),true));' | Set-Content -Encoding ascii "$lab/keys.php"
    if ($LASTEXITCODE) { throw 'Lab key generation failed' }
}
Copy-Item scripts/lab-config.php "$site/wp-config.php" -Force
Copy-Item wordpress/wp-content/mu-plugins/stockifybd-local.php "$site/wp-content/mu-plugins/" -Force
Copy-Item wordpress/wp-content/themes/stockifybd "$site/wp-content/themes/" -Recurse -Force
function Invoke-Lab {
    & $php "$cache/wp-cli.phar" "--path=$site" @args
    if ($LASTEXITCODE) { throw "WP-CLI failed: $($args[0]) $($args[1])" }
}
& $php "$PSScriptRoot/install-fixture.php" $lab
if ($LASTEXITCODE) { throw "Fixture install failed" }
Invoke-Lab plugin activate woocommerce
Invoke-Lab theme activate stockifybd
Invoke-Lab option update woocommerce_currency BDT
Invoke-Lab option update timezone_string Asia/Dhaka
Invoke-Lab option update woocommerce_default_country BD
Invoke-Lab option update blog_public 0
Invoke-Lab eval-file "$root/tests/local-smoke.php"
