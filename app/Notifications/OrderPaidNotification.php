<?php

namespace App\Notifications;

use App\Enums\LicenseEdition;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email konfirmasi pembelian beserta kunci lisensi (RTD-055). Dikirim lewat queue
 * agar webhook Xendit tetap cepat; data lisensi dibaca ulang saat email dibuat,
 * sehingga lisensi yang sudah dicabut tidak ikut terkirim.
 */
class OrderPaidNotification extends Notification implements ShouldQueue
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
        $order = $this->order->loadMissing(['license', 'targetLicense']);
        $license = $order->relatedLicense();
        $timezone = config('app.display_timezone');
        $product = trim($order->product_name.' '.($order->product_version ?? ''));

        $message = (new MailMessage)
            ->subject('Pembayaran diterima: '.$order->product_name)
            ->greeting('Halo '.$notifiable->name.'!')
            ->line('Terima kasih, pembayaran Anda sudah kami terima.')
            ->line('**Nomor pesanan:** '.$order->reference)
            ->line('**Produk:** '.$product)
            ->line('**Total:** '.$order->formattedAmount())
            ->line('**Dibayar:** '.$order->paid_at?->timezone($timezone)->translatedFormat('d M Y H:i T'));

        if ($order->type === OrderType::Upgrade) {
            if ($license?->isActive() && $license->edition === LicenseEdition::Pro) {
                $message
                    ->line('Lisensi Anda sekarang edisi **Pro**. Kunci dan domain tetap sama.')
                    ->line('Update gratis sampai '.$license->updates_until->timezone($timezone)->translatedFormat('d M Y').'.')
                    ->line('Buka pengaturan lisensi di aplikasi, lalu aktifkan ulang kunci yang sama agar fitur Pro terbuka.');
            }
        } elseif ($order->type === OrderType::Renewal) {
            if ($license?->isActive() && $order->license_changes !== null) {
                $message
                    ->line('Masa update lisensi Anda diperpanjang sampai **'.$license->updates_until->timezone($timezone)->translatedFormat('d M Y').'**.')
                    ->line('Versi baru yang dirilis selama masa itu bisa diunduh dari halaman akun Anda. Kunci lisensi tetap sama.');
            }
        } elseif ($license?->isActive()) {
            $message
                ->line('**Kunci lisensi:** `'.$license->key.'`')
                ->line('Update gratis sampai '.$license->updates_until->timezone($timezone)->translatedFormat('d M Y').'. '
                    .($license->activation_limit === null
                        ? 'Lisensi ini tanpa batas aktivasi.'
                        : 'Lisensi ini bisa diaktifkan di '.$license->activation_limit.' perangkat.'))
                ->line('Simpan kunci ini dan jangan bagikan ke orang lain.');
        }

        return $message
            ->action('Lihat pesanan', route('account.orders.show', $order))
            ->line('Kunci lisensi juga selalu bisa dilihat di halaman akun Anda.');
    }
}
