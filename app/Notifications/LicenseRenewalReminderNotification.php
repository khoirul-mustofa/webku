<?php

namespace App\Notifications;

use App\Models\License;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Pengingat bahwa masa update lisensi segera berakhir (RTD-069), dikirim sekali per masa
 * update oleh `licenses:remind-renewal`.
 */
class LicenseRenewalReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public License $license, public string $price) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $until = $this->license->updates_until->timezone(config('app.display_timezone'))->translatedFormat('d M Y');

        return (new MailMessage)
            ->subject('Masa update '.$this->license->product_name.' berakhir '.$until)
            ->greeting('Halo '.$notifiable->name.'!')
            ->line('Masa update lisensi **'.$this->license->product_name.'** Anda berakhir pada **'.$until.'**.')
            ->line('Perpanjang 1 tahun seharga **'.$this->price.'** agar tetap bisa mengunduh versi baru dan mendapat dukungan.')
            ->line('Tanpa perpanjangan, aplikasi tetap bisa dipakai selamanya dengan versi yang sudah Anda miliki.')
            ->action('Perpanjang di halaman akun', route('account.dashboard'));
    }
}
