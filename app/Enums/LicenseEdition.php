<?php

namespace App\Enums;

/** Edisi aplikasi berlisensi (ADR 0006). */
enum LicenseEdition: string
{
    case Lite = 'lite';
    case Pro = 'pro';

    public function label(): string
    {
        return match ($this) {
            self::Lite => 'Lite',
            self::Pro => 'Pro',
        };
    }
}
