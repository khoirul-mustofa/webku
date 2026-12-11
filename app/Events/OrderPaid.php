<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Order lunas dan terverifikasi. Dipicu setelah transaksi DB commit.
 * Listener: SendOrderPaidNotification (email konfirmasi, RTD-055).
 */
class OrderPaid
{
    use Dispatchable;

    public function __construct(public Order $order) {}
}
