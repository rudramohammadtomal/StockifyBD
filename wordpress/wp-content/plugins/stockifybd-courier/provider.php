<?php
namespace StockifyBD\Courier;

defined('ABSPATH') || exit;

interface CourierProvider {
    public function supports(string $operation): bool;
    public function book(string $invoice): array;
    public function tracking(string $invoice): array;
}

function require_mock_mode(): void {
    $mode = defined('STORE_EXTERNAL_MODE') ? STORE_EXTERNAL_MODE : 'mock';
    $live = defined('STORE_STEADFAST_ENABLED') ? STORE_STEADFAST_ENABLED : false;
    if (!in_array(wp_get_environment_type(), ['local', 'staging'], true) || $mode !== 'mock' || $live !== false) {
        throw new \RuntimeException('Courier disabled for this configuration.');
    }
}

final class MockCourierProvider implements CourierProvider {
    public function __construct(private readonly string $profile) {
        require_mock_mode();
        if (!in_array($profile, ['history', 'status'], true)) {
            throw new \InvalidArgumentException('Unknown mock profile.');
        }
    }

    public function supports(string $operation): bool {
        return in_array($operation, ['book', 'status'], true) || ($operation === 'history' && $this->profile === 'history');
    }

    private function validate_invoice(string $invoice): void {
        require_mock_mode();
        if (!preg_match('/\AMOCK-[1-9][0-9]*-[1-9][0-9]*-1\z/', $invoice)) {
            throw new \InvalidArgumentException('A mock parcel invoice is required.');
        }
    }

    public function book(string $invoice): array {
        $this->validate_invoice($invoice);
        return ['consignment' => 'C-' . $invoice, 'tracking_code' => 'T-' . $invoice];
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
