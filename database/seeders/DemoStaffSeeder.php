<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Akun staf demo untuk development lokal. Password lemah dan diketahui umum,
 * jadi seeder ini menolak berjalan di luar environment local/testing.
 * Untuk server sungguhan gunakan `php artisan app:create-staff`.
 */
class DemoStaffSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('DemoStaffSeeder hanya boleh dijalankan di environment local/testing.');
        }

        foreach ([
            ['name' => 'Admin Demo', 'email' => 'admin@rakitide.test', 'role' => UserRole::Admin],
            ['name' => 'Editor Demo', 'email' => 'editor@rakitide.test', 'role' => UserRole::Editor],
        ] as $staff) {
            $user = User::firstOrNew(['email' => $staff['email']]);
            $user->forceFill([
                'name' => $staff['name'],
                'password' => self::PASSWORD,
                'role' => $staff['role'],
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
