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
    public const SAMPLES = ['baseline','in_transit','hold','delivered','refused','returned','partial_delivered','unknown','outage','throttled','late'];
    public function __construct(private readonly string $profile, private readonly string $scenario = 'accepted', private readonly string $sample = 'baseline') {
        require_mock_mode();
        if (!in_array($sample,self::SAMPLES,true)) throw new \InvalidArgumentException('Unknown mock tracking sample.');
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
        if ($this->sample === 'outage') throw new MockTrackingFailure('provider_unavailable');
        if ($this->sample === 'throttled') throw new MockTrackingFailure('rate_limited', 1800);
        // Explicit samples, never generated from elapsed time. Only history has carrier timestamps.
        [$status,$at] = match ($this->sample) {
            'in_transit'=>['in_transit','2026-01-01 13:00:00'],
            'hold'=>['hold','2026-01-02 10:00:00'],
            'delivered'=>['delivered','2026-01-03 11:00:00'],
            'refused'=>['refused','2026-01-03 11:00:00'],
            'returned'=>['returned','2026-01-04 11:00:00'],
            'partial_delivered'=>['partial_delivered','2026-01-03 11:00:00'],
            'unknown'=>['unmapped_fixture','2026-01-04 12:00:00'],
            'late'=>['in_review','2026-01-01 08:00:00'],
            default=>['pending','2026-01-01 09:00:00'],
        };
        if ($this->supports('history') && $this->sample !== 'baseline') {
            $event = ['id'=>'sample-'.$this->sample,'status'=>$status,'utc'=>$at];
            if ($this->sample === 'in_transit') {
                $event += ['hub'=>'dhaka','next_hub'=>'chattogram'];
                $events[] = $event;
                // The mock history feed deliberately repeats and reorders two records.
                $without_id = ['status'=>'in_review','utc'=>'2026-01-01 08:10:00'];
                $events[] = $without_id;
                $events[] = $without_id;
            }
            $events[] = $event;
        }
        return ['source'=>'mock','invoice'=>$invoice,'status'=>$status,
            'status_utc'=>$this->supports('history') ? $at : null,'events'=>$events];
    }
}
