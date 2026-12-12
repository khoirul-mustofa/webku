<?php

namespace App\Enums;

enum OrderType: string
{
    /** Pembelian produk; lisensi baru terbit saat lunas. */
    case Purchase = 'purchase';

    /** Upgrade lisensi Lite yang sudah ada ke Pro (RTD-063, ADR 0006 bagian 2). */
    case Upgrade = 'upgrade';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Pembelian',
            self::Upgrade => 'Upgrade ke Pro',
        };
    }
}
