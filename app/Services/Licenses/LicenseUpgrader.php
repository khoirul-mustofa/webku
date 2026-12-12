<?php

namespace App\Services\Licenses;

use App\Enums\LicenseEdition;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Collection;
use LogicException;

/**
 * Upgrade lisensi Lite ke Pro (RTD-063, ADR 0006 bagian 2).
 *
 * Harga = harga Pro saat ini dikurangi harga Lite saat ini, keduanya `currentPrice()`
 * dan dihitung server. Saat order upgrade lunas, lisensi yang sama berubah menjadi Pro
 * (kunci dan domain tetap) dalam transaksi pembayaran; refund mengembalikannya ke Lite.
 */
class LicenseUpgrader
{
    /**
     * Penawaran upgrade untuk beberapa lisensi sekaligus (dua query, tanpa N+1).
     *
     * @param  Collection<int, License>  $licenses
     * @return array<int, array{product: Product, amount: int}> per id lisensi
     */
    public function quotes(Collection $licenses): array
    {
        $eligible = $licenses->filter(fn (License $license): bool => $license->isActive()
            && $license->edition === LicenseEdition::Lite
            && $license->app_code !== null);

        if ($eligible->isEmpty()) {
            return [];
        }

        $products = Product::query()
            ->whereIn('app_code', $eligible->pluck('app_code')->unique())
            ->whereNotNull('license_edition')
            ->orderBy('id')
            ->get();

        $quotes = [];
        foreach ($eligible as $license) {
            $pro = $products->first(fn (Product $product): bool => $product->app_code === $license->app_code
                && $product->license_edition === LicenseEdition::Pro
                && $product->status === Product::STATUS_ACTIVE);
            // Harga Lite dari produk asal lisensi; bila sudah dihapus, dari produk Lite lain untuk aplikasi yang sama.
            $lite = $products->firstWhere('id', $license->product_id)
                ?? $products->first(fn (Product $product): bool => $product->app_code === $license->app_code
                    && $product->license_edition === LicenseEdition::Lite);

            if ($pro === null || $lite === null) {
                continue;
            }

            $amount = max(0, $pro->currentPrice() - $lite->currentPrice());
            // Nominal 0 tidak bisa dibayar lewat Xendit; upgrade seperti itu ditangani manual.
            if ($amount > 0) {
                $quotes[$license->id] = ['product' => $pro, 'amount' => $amount];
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
     * Terapkan upgrade untuk order yang baru lunas. Dipanggil OrderPaymentService di dalam
     * transaksi status lunas. Idempotent: order yang sudah diterapkan tidak diproses lagi.
     */
    public function apply(Order $order): void
    {
        if ($order->type !== OrderType::Upgrade || $order->status !== OrderStatus::Paid || $order->paid_at === null) {
            throw new LogicException('Upgrade hanya diterapkan untuk order upgrade yang sudah lunas.');
        }

        if ($order->license_changes !== null || $order->target_license_id === null) {
            return;
        }

        $license = License::query()->lockForUpdate()->find($order->target_license_id);
        // Lisensi yang sudah Pro atau dicabut tidak diubah; order tetap lunas dan admin
        // melihat `license_changes` kosong sebagai tanda perlu refund manual.
        if ($license === null || ! $license->isActive() || $license->edition !== LicenseEdition::Lite) {
            return;
        }

        $order->loadMissing('product:id,name,version');
        $before = $this->snapshot($license);

        // Masa update menjadi 1 tahun sejak upgrade, atau tetap bila sisa masa lama lebih panjang.
        $newUntil = $order->paid_at->copy()->addMonthsNoOverflow(License::UPDATE_PERIOD_MONTHS);

        $license->forceFill([
            'edition' => LicenseEdition::Pro,
            'product_id' => $order->product_id,
            'product_name' => $order->product?->name ?? $license->product_name,
            'product_version' => $order->product?->version ?? $license->product_version,
            'updates_until' => $newUntil->greaterThan($license->updates_until) ? $newUntil : $license->updates_until,
        ])->save();

        $order->forceFill(['license_changes' => ['before' => $before, 'after' => $this->snapshot($license)]])->save();
    }

    /**
     * Kembalikan lisensi ke keadaan sebelum upgrade (refund order upgrade). Lisensi tidak
     * dicabut. Mengembalikan true bila ada yang diubah.
     */
    public function revert(Order $order): bool
    {
        $changes = $order->license_changes;
        if ($order->type !== OrderType::Upgrade || $changes === null || $order->target_license_id === null) {
            return false;
        }

        $license = License::query()->lockForUpdate()->find($order->target_license_id);
        if ($license === null || $license->edition !== LicenseEdition::Pro) {
            return false;
        }

        $before = $changes['before'];
        $license->forceFill([
            'edition' => LicenseEdition::from($before['edition']),
            'product_id' => $before['product_id'],
            'product_name' => $before['product_name'],
            'product_version' => $before['product_version'],
        ]);

        // Masa update hanya dikembalikan bila belum diubah lagi setelah upgrade.
        if ($license->updates_until->toIso8601ZuluString() === $changes['after']['updates_until']) {
            $license->updates_until = $before['updates_until'];
        }

        $license->save();

        return true;
    }

    /**
     * @return array{edition: string|null, product_id: int|null, product_name: string, product_version: string|null, updates_until: string}
     */
    private function snapshot(License $license): array
    {
        return [
            'edition' => $license->edition?->value,
            'product_id' => $license->product_id,
            'product_name' => $license->product_name,
            'product_version' => $license->product_version,
            'updates_until' => $license->updates_until->toIso8601ZuluString(),
        ];
    }
}
