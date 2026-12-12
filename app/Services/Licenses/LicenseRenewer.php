<?php

namespace App\Services\Licenses;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Perpanjangan masa update 1 tahun (RTD-069). Lisensi tetap berlaku selamanya untuk versi
 * yang sudah dimiliki; perpanjangan membuka akses ke rilis baru dan dukungan.
 *
 * Harga = `products.renewal_price` produk lisensi saat ini. Ditawarkan sejak
 * OFFER_DAYS_BEFORE hari sebelum masa update berakhir, juga setelah berakhir.
 */
class LicenseRenewer
{
    public const OFFER_DAYS_BEFORE = 60;

    /**
     * @param  Collection<int, License>  $licenses
     * @return array<int, array{product: Product, amount: int}> per id lisensi
     */
    public function quotes(Collection $licenses): array
    {
        $eligible = $licenses->filter(fn (License $license): bool => $license->isActive()
            && $license->product_id !== null
            && $license->updates_until->lessThanOrEqualTo(now()->addDays(self::OFFER_DAYS_BEFORE)));

        if ($eligible->isEmpty()) {
            return [];
        }

        $products = Product::query()
            ->active()
            ->whereIn('id', $eligible->pluck('product_id')->unique())
            ->where('renewal_price', '>', 0)
            ->get()
            ->keyBy('id');

        $quotes = [];
        foreach ($eligible as $license) {
            $product = $products->get($license->product_id);
            if ($product !== null) {
                $quotes[$license->id] = ['product' => $product, 'amount' => $product->renewal_price];
            }
        }

        return $quotes;
    }

    /**
     * @return array{product: Product, amount: int}|null
     */
    public function quote(License $license): ?array
    {
        return $this->quotes(collect([$license]))[$license->id] ?? null;
    }

    /**
     * Masa update baru: 1 tahun dari akhir masa lama, atau dari tanggal bayar bila masa lama
     * sudah lewat. Dipanggil di dalam transaksi status lunas; idempotent.
     */
    public function apply(Order $order): void
    {
        if ($order->type !== OrderType::Renewal || $order->status !== OrderStatus::Paid || $order->paid_at === null) {
            throw new LogicException('Perpanjangan hanya diterapkan untuk order perpanjangan yang sudah lunas.');
        }

        if ($order->license_changes !== null || $order->target_license_id === null) {
            return;
        }

        $license = License::query()->lockForUpdate()->find($order->target_license_id);
        // Lisensi yang dicabut tidak diperpanjang; admin melihat peringatan untuk refund.
        if ($license === null || ! $license->isActive()) {
            return;
        }

        $before = $license->updates_until->toIso8601ZuluString();
        $start = $license->updates_until->greaterThan($order->paid_at) ? $license->updates_until : $order->paid_at;

        $license->forceFill([
            'updates_until' => $start->copy()->addMonthsNoOverflow(License::UPDATE_PERIOD_MONTHS),
        ])->save();

        $order->forceFill(['license_changes' => [
            'before' => ['updates_until' => $before],
            'after' => ['updates_until' => $license->updates_until->toIso8601ZuluString()],
        ]])->save();
    }

    /**
     * Refund perpanjangan: masa update dikembalikan bila belum berubah lagi sejak itu.
     */
    public function revert(Order $order): bool
    {
        $changes = $order->license_changes;
        if ($order->type !== OrderType::Renewal || $changes === null || $order->target_license_id === null) {
            return false;
        }

        $license = License::query()->lockForUpdate()->find($order->target_license_id);
        if ($license === null || $license->updates_until->toIso8601ZuluString() !== $changes['after']['updates_until']) {
            return false;
        }

        $license->forceFill(['updates_until' => $changes['before']['updates_until']])->save();

        return true;
    }
}
