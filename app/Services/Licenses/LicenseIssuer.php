<?php

namespace App\Services\Licenses;

use App\Enums\LicenseStatus;
use App\Enums\OrderStatus;
use App\Models\License;
use App\Models\Order;
use LogicException;

/**
 * Menerbitkan lisensi untuk order lunas. Dipanggil oleh OrderPaymentService di dalam
 * transaksi yang sama dengan perubahan status order, sehingga order lunas selalu
 * punya lisensi dan kegagalan menerbitkan lisensi membatalkan status lunas.
 * Juga mencabut lisensi saat order di-refund.
 */
class LicenseIssuer
{
    /**
     * Idempotent: order yang sudah punya lisensi mengembalikan lisensi yang ada.
     */
    public function issueFor(Order $order): License
    {
        if ($order->status !== OrderStatus::Paid || $order->paid_at === null) {
            throw new LogicException('Lisensi hanya terbit untuk order yang sudah lunas.');
        }

        $existing = License::query()->where('order_id', $order->id)->first();
        if ($existing) {
            return $existing;
        }

        $order->loadMissing('product:id,activation_limit,app_code,license_edition');

        $license = new License;
        $license->forceFill([
            'key' => $this->uniqueKey(),
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'product_id' => $order->product_id,
            'product_name' => $order->product_name,
            'product_version' => $order->product_version,
            // Aplikasi dan edisi menentukan isi token aktivasi (ADR 0006).
            'app_code' => $order->product?->app_code,
            'edition' => $order->product?->app_code ? $order->product->license_edition : null,
            // Batas aktivasi mengikuti produk saat lisensi terbit; perubahan produk berikutnya
            // tidak mengubah lisensi yang sudah dijual.
            'activation_limit' => $order->product?->activation_limit,
            'updates_until' => $order->paid_at->copy()->addMonthsNoOverflow(License::UPDATE_PERIOD_MONTHS),
            'status' => LicenseStatus::Active,
        ])->save();

        return $license;
    }

    /**
     * Cabut lisensi aktif milik order (refund, RTD-045). Mengembalikan true bila ada
     * lisensi yang dicabut. Dipanggil di dalam transaksi perubahan status order.
     */
    public function revokeFor(Order $order): bool
    {
        $license = License::query()->where('order_id', $order->id)->lockForUpdate()->first();
        if ($license === null || $license->status === LicenseStatus::Revoked) {
            return false;
        }

        $license->forceFill(['status' => LicenseStatus::Revoked, 'revoked_at' => now()])->save();

        return true;
    }

    private function uniqueKey(): string
    {
        do {
            $key = License::newKey();
        } while (License::query()->where('key', $key)->exists());

        return $key;
    }
}
