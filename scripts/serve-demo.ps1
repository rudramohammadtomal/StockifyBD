# This entry point is for the prepared loopback demo. PHP stays in the foreground for Ctrl+C.
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$php = (Resolve-Path '.local/php/php.exe').Path
if (!(Test-Path '.local/router.php') -or !(Test-Path 'wordpress/wp-content/mu-plugins/stockifybd-local.php')) {
    throw 'This launcher requires the prepared StockifyBD demo.'
}
if (Get-NetTCPConnection -State Listen -LocalPort 8895 -ErrorAction SilentlyContinue) {
    throw 'The local demo port 8895 is already in use.'
}
$phpArgs = @()
if (Test-Path '.local/php/ext/php_opcache.dll') {
    $modules = & $php -m
    if ($modules -notcontains 'Zend OPcache') { $phpArgs += @('-d','zend_extension=opcache') }
    $phpArgs += @('-d','opcache.enable_cli=1','-d','opcache.memory_consumption=128','-d','opcache.max_accelerated_files=20000',
        '-d','opcache.validate_timestamps=1','-d','opcache.revalidate_freq=0')
}
$warm = Start-Job -ScriptBlock {
    for ($i=0;$i -lt 12;$i++) {
        try {
            $page=Invoke-WebRequest 'http://127.0.0.1:8895/' -UseBasicParsing -TimeoutSec 15
            if ($page.StatusCode -eq 200) { return }
        } catch { Start-Sleep -Milliseconds 300 }
    }
}
try {
    Write-Host 'StockifyBD local demo at http://127.0.0.1:8895/. Press Ctrl+C to stop.'
    & $php @phpArgs -S 127.0.0.1:8895 -t wordpress .local/router.php
} finally {
    Remove-Job -Job $warm -Force
}
