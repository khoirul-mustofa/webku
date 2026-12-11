<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Order lunas dan terverifikasi. Dipicu setelah transaksi DB commit.
 * Penerbitan lisensi (RTD-044) akan mendengarkan event ini.
 */
class OrderPaid
{
    use Dispatchable;

    public function __construct(public Order $order) {}
}
