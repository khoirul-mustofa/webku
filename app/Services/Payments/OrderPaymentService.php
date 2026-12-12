<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Events\OrderPaid;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderRefundedNotification;
use App\Services\Licenses\LicenseIssuer;
use App\Services\Licenses\LicenseRenewer;
use App\Services\Licenses\LicenseUpgrader;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use LogicException;

/**
 * Satu-satunya tempat yang membuat order dan mengubah status pembayarannya.
 *
 * Status hanya berubah berdasarkan objek sesi yang diambil langsung dari API Xendit
 * (bukan dari isi webhook atau redirect browser), dicocokkan reference, amount,
 * currency, dan tipe sesinya, lalu diterapkan dalam transaksi dengan row lock
 * sehingga webhook ganda, retry, dan event tidak berurutan aman. Lisensi diterbitkan
 * dalam transaksi yang sama saat order menjadi lunas (RTD-044).
 */
class OrderPaymentService
{
    public const RESULT_PROCESSED = 'processed';

    public const RESULT_IGNORED = 'ignored';

    public const RESULT_MISMATCH = 'mismatch';

    public function __construct(
        private XenditClient $xendit,
        private LicenseIssuer $licenses,
        private LicenseUpgrader $upgrader,
        private LicenseRenewer $renewer,
    ) {}

    /**
     * Buat order + sesi pembayaran, atau pakai ulang order tertunda yang masih bisa dibayar.
     *
     * @throws PaymentGatewayException
     */
    public function checkout(User $customer, Product $product): Order
    {
        $existing = Order::query()
            ->whereBelongsTo($customer)
            ->whereBelongsTo($product)
            ->where('type', OrderType::Purchase)
            ->where('status', OrderStatus::Pending)
            ->where('amount', $product->currentPrice())
            ->where('currency', $product->currency)
            ->where('expires_at', '>', now()->addMinutes(5))
            ->whereNotNull('payment_url')
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $order = new Order;
        $order->forceFill([
            'reference' => Order::newReference(),
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_version' => $product->version,
            // Nominal selalu dari database, tidak pernah dari request.
            'amount' => $product->currentPrice(),
            'currency' => $product->currency,
            'status' => OrderStatus::Pending,
            'expires_at' => now()->addMinutes(config('services.xendit.session_ttl_minutes')),
        ])->save();

        return $this->startSession($order, $customer);
    }

    /**
     * Order upgrade lisensi Lite ke Pro (RTD-063). Nominal dihitung LicenseUpgrader dari
     * database; null bila lisensi tidak bisa di-upgrade. Order tertunda yang masih berlaku
     * untuk lisensi dan nominal yang sama dipakai ulang.
     *
     * @throws PaymentGatewayException
     */
    public function checkoutUpgrade(User $customer, License $license): ?Order
    {
        $quote = $this->upgrader->quote($license);

        return $quote === null ? null : $this->checkoutForLicense($customer, $license, OrderType::Upgrade, $quote, 'Upgrade ke '.$quote['product']->name);
    }

    /**
     * Order perpanjangan masa update 1 tahun (RTD-069), nominal `renewal_price` produk
     * dari LicenseRenewer; null bila lisensi tidak bisa diperpanjang.
     *
     * @throws PaymentGatewayException
     */
    public function checkoutRenewal(User $customer, License $license): ?Order
    {
        $quote = $this->renewer->quote($license);

        return $quote === null ? null : $this->checkoutForLicense($customer, $license, OrderType::Renewal, $quote, 'Perpanjangan update '.$quote['product']->name);
    }

    /**
     * @param  array{product: Product, amount: int}  $quote
     *
     * @throws PaymentGatewayException
     */
    private function checkoutForLicense(User $customer, License $license, OrderType $type, array $quote, string $name): ?Order
    {
        if ($license->user_id !== $customer->id) {
            return null;
        }

        $product = $quote['product'];

        $existing = Order::query()
            ->whereBelongsTo($customer)
            ->where('type', $type)
            ->where('target_license_id', $license->id)
            ->where('status', OrderStatus::Pending)
            ->where('amount', $quote['amount'])
            ->where('expires_at', '>', now()->addMinutes(5))
            ->whereNotNull('payment_url')
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $order = new Order;
        $order->forceFill([
            'reference' => Order::newReference(),
            'type' => $type,
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'target_license_id' => $license->id,
            'product_name' => $name,
            'product_version' => $product->version,
            'amount' => $quote['amount'],
            'currency' => $product->currency,
            'status' => OrderStatus::Pending,
            'expires_at' => now()->addMinutes(config('services.xendit.session_ttl_minutes')),
        ])->save();

        return $this->startSession($order, $customer);
    }

    /**
     * @throws PaymentGatewayException
     */
    private function startSession(Order $order, User $customer): Order
    {
        try {
            $session = $this->xendit->createSession($order, $customer);
        } catch (PaymentGatewayException $e) {
            $order->forceFill(['status' => OrderStatus::Failed])->save();

            throw $e;
        }

        $order->forceFill([
            'payment_session_id' => $session['payment_session_id'],
            'payment_url' => $session['payment_link_url'] ?? null,
            'expires_at' => isset($session['expires_at']) ? now()->parse($session['expires_at']) : $order->expires_at,
        ])->save();

        if ($order->payment_url === null) {
            $order->forceFill(['status' => OrderStatus::Failed])->save();

            throw new PaymentGatewayException('Xendit tidak mengembalikan tautan pembayaran.');
        }

        return $order;
    }

    /**
     * Ambil status sesi dari Xendit lalu terapkan ke order.
     *
     * @throws PaymentGatewayException
     */
    public function syncFromProvider(Order $order): string
    {
        if ($order->payment_session_id === null) {
            return self::RESULT_IGNORED;
        }

        return $this->applySession($order, $this->xendit->getSession($order->payment_session_id));
    }

    /**
     * Catat refund manual (RTD-045, ADR 0004): dana dikembalikan admin lewat dashboard
     * Xendit, lalu di sini order ditandai `refunded`, lisensinya dicabut, dan jejaknya
     * masuk audit log, semuanya dalam satu transaksi. Pembeli dikabari lewat email.
     *
     * @throws LogicException bila order tidak (lagi) berstatus lunas
     */
    public function refund(Order $order, string $reason, User $admin): void
    {
        DB::transaction(function () use ($order, $reason, $admin): void {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== OrderStatus::Paid) {
                throw new LogicException('Hanya order lunas yang bisa di-refund.');
            }

            $locked->forceFill([
                'status' => OrderStatus::Refunded,
                'refunded_at' => now(),
                'refund_reason' => $reason,
            ])->save();
            $changes = AuditLog::diff($locked);
            // Refund upgrade mengembalikan lisensi ke Lite, refund perpanjangan mengembalikan
            // masa update; refund pembelian mencabut lisensi.
            $licenseChange = match ($locked->type) {
                OrderType::Upgrade => $this->upgrader->revert($locked) ? ['from' => 'Pro', 'to' => 'Lite'] : null,
                OrderType::Renewal => $this->renewer->revert($locked)
                    ? ['from' => 'update s.d. '.$locked->license_changes['after']['updates_until'], 'to' => 'update s.d. '.$locked->license_changes['before']['updates_until']]
                    : null,
                OrderType::Purchase => $this->licenses->revokeFor($locked) ? ['from' => 'aktif', 'to' => 'dicabut'] : null,
            };
            if ($licenseChange !== null) {
                $changes['license'] = $licenseChange;
            }

            AuditLog::record('order.refunded', $locked, $changes, $admin);
        });

        $order->refresh();
        $order->loadMissing('user')->user->notify(new OrderRefundedNotification($order));
    }

    /**
     * Order tanpa sesi Xendit (proses terhenti sebelum sesi dibuat) tidak mungkin
     * dibayar: tandai kedaluwarsa setelah lewat `expires_at`.
     */
    public function expireWithoutSession(Order $order): string
    {
        return DB::transaction(function () use ($order): string {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->payment_session_id !== null || $locked->expires_at?->isFuture()) {
                return self::RESULT_IGNORED;
            }

            return $this->markExpired($locked);
        });
    }

    /**
     * Terapkan objek sesi (hasil GET dari Xendit) ke order. Idempotent.
     *
     * @param  array<string, mixed>  $session
     */
    public function applySession(Order $order, array $session): string
    {
        if (! $this->sessionMatchesOrder($order, $session)) {
            Log::critical('Xendit session does not match order', [
                'order' => $order->reference,
                'session_id' => $session['payment_session_id'] ?? null,
                'reference_id' => $session['reference_id'] ?? null,
                'amount' => $session['amount'] ?? null,
                'currency' => $session['currency'] ?? null,
            ]);

            return self::RESULT_MISMATCH;
        }

        $paid = false;

        $result = DB::transaction(function () use ($order, $session, &$paid): string {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            return match ($session['status'] ?? null) {
                'COMPLETED' => $this->markPaid($locked, $session, $paid),
                'EXPIRED', 'CANCELED' => $this->markExpired($locked),
                default => self::RESULT_IGNORED,
            };
        });

        $order->refresh();

        if ($paid) {
            OrderPaid::dispatch($order);
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function markPaid(Order $order, array $session, bool &$paid): string
    {
        // Pending, kedaluwarsa (event tidak berurutan), atau gagal tetap jadi lunas bila uang
        // terbukti masuk. Lunas/dikembalikan tidak diubah lagi (webhook ganda).
        if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Expired, OrderStatus::Failed], true)) {
            return self::RESULT_IGNORED;
        }

        $order->forceFill([
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
            'payment_id' => is_string($session['payment_id'] ?? null) ? $session['payment_id'] : null,
        ])->save();
        // Satu transaksi dengan status lunas: tidak ada order lunas tanpa lisensi/upgrade.
        match ($order->type) {
            OrderType::Upgrade => $this->upgrader->apply($order),
            OrderType::Renewal => $this->renewer->apply($order),
            OrderType::Purchase => $this->licenses->issueFor($order),
        };
        $paid = true;

        return self::RESULT_PROCESSED;
    }

    private function markExpired(Order $order): string
    {
        if ($order->status !== OrderStatus::Pending) {
            return self::RESULT_IGNORED;
        }

        $order->forceFill(['status' => OrderStatus::Expired])->save();

        return self::RESULT_PROCESSED;
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function sessionMatchesOrder(Order $order, array $session): bool
    {
        return ($session['payment_session_id'] ?? null) === $order->payment_session_id
            && ($session['reference_id'] ?? null) === $order->reference
            && ($session['session_type'] ?? null) === 'PAY'
            && ($session['currency'] ?? null) === $order->currency
            && is_numeric($session['amount'] ?? null)
            && (int) round((float) $session['amount']) === $order->amount
            && (float) $session['amount'] === (float) $order->amount;
    }
}
