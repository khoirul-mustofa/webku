<?php

namespace App\Services\Licenses;

use RuntimeException;

/** Aktivasi ditolak; pesan aman ditampilkan ke pemasang aplikasi. */
class LicenseActivationException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 403)
    {
        parent::__construct($message);
    }
}
