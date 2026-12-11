<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Notifications\OrderPaidNotification;

/**
 * Kirim email konfirmasi pembelian ke pembeli. Didaftarkan otomatis lewat event
 * discovery. OrderPaid hanya dipicu sekali per order (transisi ke lunas), jadi
 * webhook ganda tidak mengirim email ganda.
 */
class SendOrderPaidNotification
{
    public function handle(OrderPaid $event): void
    {
        $order = $event->order->loadMissing('user');

        $order->user->notify(new OrderPaidNotification($order));
    }
}
