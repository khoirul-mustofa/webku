<?php

namespace App\Enums;

/**
 * Role staf yang boleh masuk panel admin. User tanpa role (null) tidak punya akses admin.
 */
enum UserRole: string
{
    /** Akses penuh: konten, kategori, dan produk. */
    case Admin = 'admin';

    /** Mengelola artikel dan kategori saja. */
    case Editor = 'editor';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Editor => 'Editor',
        };
    }
}
