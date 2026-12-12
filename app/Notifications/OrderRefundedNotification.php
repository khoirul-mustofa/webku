<?php

namespace App\Notifications;

use App\Enums\OrderType;
use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Kabar ke pembeli bahwa refund sudah diproses dan lisensinya dicabut (RTD-045).
 */
class OrderRefundedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Order $order)
    {
        $this->afterCommit();
    }

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $order = $this->order;

        return (new MailMessage)
            ->subject('Refund diproses: '.$order->product_name)
            ->greeting('Halo '.$notifiable->name.'!')
            ->line('Refund untuk pesanan Anda sudah kami proses.')
            ->line('**Nomor pesanan:** '.$order->reference)
            ->line('**Produk:** '.$order->product_name)
            ->line('**Nominal:** '.$order->formattedAmount())
            ->line('Dana kembali lewat metode pembayaran yang Anda pakai. Lama prosesnya mengikuti bank atau e-wallet Anda.')
            ->line(match ($order->type) {
                OrderType::Upgrade => 'Lisensi Anda kembali ke edisi Lite. Kunci yang sama tetap berlaku untuk fitur Lite.',
                OrderType::Renewal => 'Masa update lisensi Anda kembali ke tanggal sebelum perpanjangan. Kunci lisensi tetap berlaku.',
                OrderType::Purchase => 'Kunci lisensi untuk pesanan ini sudah dicabut dan tidak bisa dipakai lagi.',
            })
            ->action('Lihat pesanan', route('account.orders.show', $order));
    }
}
