<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

interface CourierProvider {
    public function supports(string $operation): bool;
    public function book(string $invoice): array;
    public function tracking(string $invoice): array;
    public function lookup(string $invoice): ?array;
}

function require_mock_mode(): void {
    $mode = defined('STORE_EXTERNAL_MODE') ? STORE_EXTERNAL_MODE : 'mock';
    $live = defined('STORE_STEADFAST_ENABLED') ? STORE_STEADFAST_ENABLED : false;
    if (!in_array(wp_get_environment_type(), ['local', 'staging'], true) || $mode !== 'mock' || $live !== false) {
        throw new \RuntimeException('Courier disabled for this configuration.');
    }
}

final class MockRefusal extends \RuntimeException {}
final class MockUnclear extends \RuntimeException {}

final class MockCourierProvider implements CourierProvider {
    public function __construct(private readonly string $profile, private readonly string $scenario = 'accepted') {
        require_mock_mode();
        if (!in_array($scenario, ['accepted','timeout','status_only','unknown','rejected'], true)) throw new \InvalidArgumentException('Unknown mock outcome.');
        if (!in_array($profile, ['history', 'status'], true)) {
            throw new \InvalidArgumentException('Unknown mock profile.');
        }
    }

    public function supports(string $operation): bool {
        return in_array($operation, ['book', 'status', 'lookup'], true) || ($operation === 'history' && $this->profile === 'history');
    }

    private function validate_invoice(string $invoice): void {
        require_mock_mode();
        if (!preg_match('/\AMOCK-[1-9][0-9]*-[1-9][0-9]*-1\z/', $invoice)) {
            throw new \InvalidArgumentException('A mock parcel invoice is required.');
        }
    }

    public function book(string $invoice): array {
        $this->validate_invoice($invoice);
        global $wpdb;
        require_schema();
        $table = $wpdb->prefix.'sbd_mock_carrier_receipts';
        $evidence = match ($this->scenario) {
            'rejected' => 'rejected', 'unknown' => 'unknown', 'status_only' => 'status_only', default => 'receipt',
        };
        $receipt = ['invoice'=>$invoice, 'consignment'=>'C-'.$invoice, 'tracking_code'=>'T-'.$invoice];
        write_query($wpdb->query($wpdb->prepare("INSERT INTO $table (invoice,evidence,consignment,tracking_code,calls)
            VALUES (%s,%s,NULLIF(%s,''),NULLIF(%s,''),1) ON DUPLICATE KEY UPDATE calls=calls+1",
            $invoice, $evidence, $evidence === 'receipt' ? $receipt['consignment'] : '', $evidence === 'receipt' ? $receipt['tracking_code'] : '')));
        do_action('stockifybd_mock_carrier_recorded', $invoice);
        if ($evidence === 'rejected') throw new MockRefusal('Mock carrier declined the parcel.');
        if ($this->scenario !== 'accepted') throw new MockUnclear('Mock carrier reply unavailable.');
        return $receipt;
    }

    public function lookup(string $invoice): ?array {
        global $wpdb;
        $this->validate_invoice($invoice);
        require_schema();
        $table = $wpdb->prefix.'sbd_mock_carrier_receipts';
        $row = $wpdb->get_row($wpdb->prepare("SELECT invoice,consignment,tracking_code FROM $table WHERE invoice=%s AND evidence='receipt'", $invoice), ARRAY_A);
        return $row ?: null;
    }

    public function tracking(string $invoice): array {
        $this->validate_invoice($invoice);
        // Internal snapshots. No network, clock-driven progression or inferred geography.
        $events = $this->supports('history') ? [
            ['id'=>'fixture-1', 'status'=>'in_review', 'utc'=>'2026-01-01 08:00:00'],
            ['id'=>'fixture-2', 'status'=>'pending', 'utc'=>'2026-01-01 09:00:00'],
        ] : [];
        return ['source'=>'mock', 'status'=>'pending', 'events'=>$events];
    }
}
