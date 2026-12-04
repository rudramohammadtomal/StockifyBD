<?php
// Isolated environment guard test. Does not load WordPress or open a database.
if (PHP_SAPI !== 'cli') exit(1);
define('ABSPATH', __DIR__.'/');
function wp_get_environment_type(): string { return $GLOBALS['fixture_environment']; }
require dirname(__DIR__).'/wordpress/wp-content/plugins/stockifybd-courier/provider.php';

foreach (['local'=>true, 'staging'=>true, 'production'=>false, 'development'=>false, 'unrecognized'=>false] as $environment=>$allowed) {
    $GLOBALS['fixture_environment'] = $environment;
    try {
        $provider = new \StockifyBD\Courier\MockCourierProvider('status');
        $snapshot = $provider->tracking('MOCK-1-123-1');
    } catch (RuntimeException $exception) {
        if ($allowed || !str_contains($exception->getMessage(), 'disabled')) throw $exception;
        continue;
    }
    if (!$allowed || $snapshot !== ['source'=>'mock','invoice'=>'MOCK-1-123-1','status'=>'pending','status_utc'=>null,'events'=>[]]) {
        throw new RuntimeException('Unexpected environment or status-only facts.');
    }
}
echo "PASS local/staging mock, exact status-only facts and denied production/unknown environments.\n";
