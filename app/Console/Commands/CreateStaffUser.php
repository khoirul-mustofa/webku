<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Membuat akun staf (admin/editor) atau menaikkan role user yang sudah ada.
 * Registrasi publik tidak dibuka, jadi ini satu-satunya jalan membuat admin pertama.
 */
class CreateStaffUser extends Command
{
    protected $signature = 'app:create-staff
                            {--email= : Email staf}
                            {--name= : Nama staf (wajib untuk user baru)}
                            {--role= : admin atau editor}';

    protected $description = 'Buat akun staf (admin/editor) atau ubah role user yang sudah ada';

    public function handle(): int
    {
        $email = $this->option('email') ?: text('Email', required: true);
        $role = $this->option('role') ?: select('Role', [UserRole::Admin->value => 'Admin', UserRole::Editor->value => 'Editor']);

        $validator = Validator::make(
            ['email' => $email, 'role' => $role],
            ['email' => ['required', 'email', 'max:255'], 'role' => ['required', Rule::enum(UserRole::class)]],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            DB::transaction(function () use ($user, $role): void {
                $user->forceFill(['role' => UserRole::from($role)])->save();
                AuditLog::recordChanges('user.role_changed', $user);
            });
            $this->info("Role {$email} diubah menjadi {$role}.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: text('Nama', required: true);
        $password = password(
            label: 'Password',
            required: true,
            validate: fn (string $value): ?string => Validator::make(['password' => $value], ['password' => [Password::defaults()]])->errors()->first('password') ?: null,
        );

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['role' => UserRole::from($role), 'email_verified_at' => now()]);

        DB::transaction(function () use ($user): void {
            $user->save();
            AuditLog::record('user.created', $user, ['role' => ['from' => null, 'to' => $user->role->value]]);
        });

        $this->info("Akun {$role} {$email} berhasil dibuat.");

        return self::SUCCESS;
    }
}
