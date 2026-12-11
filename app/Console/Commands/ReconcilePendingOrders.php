<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Payments\OrderPaymentService;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Jaring pengaman bila webhook Xendit hilang (RTD-046): order `pending` yang sudah
 * berumur beberapa menit disinkronkan ulang dari API Xendit lewat
 * OrderPaymentService, jadi verifikasi dan idempotensinya sama dengan webhook.
 */
class ReconcilePendingOrders extends Command
{
    protected $signature = 'orders:reconcile
                            {--min-age=10 : Umur minimal order (menit) sebelum dicek}
                            {--limit=100 : Jumlah order maksimal per jalan}';

    protected $description = 'Sinkronkan order pending dari API Xendit (cadangan bila webhook hilang)';

    public function handle(OrderPaymentService $payments): int
    {
        $orders = Order::query()
            ->where('status', OrderStatus::Pending)
            ->where('created_at', '<=', now()->subMinutes((int) $this->option('min-age')))
            ->orderBy('expires_at')
            ->limit((int) $this->option('limit'))
            ->get();

        $counts = [];
        $failed = 0;

        foreach ($orders as $order) {
            try {
                $result = $order->payment_session_id === null
                    ? $payments->expireWithoutSession($order)
                    : $payments->syncFromProvider($order);
                $counts[$result] = ($counts[$result] ?? 0) + 1;
            } catch (PaymentGatewayException $e) {
                $failed++;
                Log::warning('Order reconciliation failed', ['order' => $order->reference, 'error' => $e->getMessage()]);
            }
        }

        $summary = collect($counts)->map(fn (int $count, string $result) => "{$result}: {$count}")->implode(', ');
        $this->info("Dicek {$orders->count()} order".($summary !== '' ? " ({$summary})" : '').($failed > 0 ? ", gagal {$failed}" : '').'.');

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
