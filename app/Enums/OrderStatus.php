<?php

namespace App\Enums;

enum OrderStatus: string
{
    /** Menunggu pembayaran di halaman Xendit. */
    case Pending = 'pending';

    /** Pembayaran terverifikasi lewat API Xendit. */
    case Paid = 'paid';

    /** Sesi pembayaran kedaluwarsa tanpa pembayaran. */
    case Expired = 'expired';

    /** Sesi pembayaran gagal dibuat. */
    case Failed = 'failed';

    /** Dana dikembalikan (RTD-045). */
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu pembayaran',
            self::Paid => 'Lunas',
            self::Expired => 'Kedaluwarsa',
            self::Failed => 'Gagal',
            self::Refunded => 'Dikembalikan',
        };
    }
}
