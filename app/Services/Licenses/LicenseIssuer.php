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

        $order->loadMissing('product:id,activation_limit');

        $license = new License;
        $license->forceFill([
            'key' => $this->uniqueKey(),
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'product_id' => $order->product_id,
            'product_name' => $order->product_name,
            'product_version' => $order->product_version,
            // Batas aktivasi mengikuti produk saat lisensi terbit; perubahan produk berikutnya
            // tidak mengubah lisensi yang sudah dijual.
            'activation_limit' => $order->product?->activation_limit,
            'updates_until' => $order->paid_at->copy()->addMonthsNoOverflow(License::UPDATE_PERIOD_MONTHS),
            'status' => LicenseStatus::Active,
        ])->save();

        return $license;
    }

    private function uniqueKey(): string
    {
        do {
            $key = License::newKey();
        } while (License::query()->where('key', $key)->exists());

        return $key;
    }
}
