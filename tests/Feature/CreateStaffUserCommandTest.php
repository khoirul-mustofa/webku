<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateStaffUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_new_admin(): void
    {
        $this->artisan('app:create-staff', ['--email' => 'admin@example.com', '--name' => 'Admin', '--role' => 'admin'])
            ->expectsQuestion('Password', 'rahasia12345')
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.com')->sole();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check('rahasia12345', $user->password));
    }

    public function test_promotes_existing_user_without_changing_password(): void
    {
        $user = User::factory()->create(['email' => 'user@example.com']);
        $passwordHash = $user->password;

        $this->artisan('app:create-staff', ['--email' => 'user@example.com', '--role' => 'editor'])
            ->assertSuccessful();

        $user->refresh();
        $this->assertSame(UserRole::Editor, $user->role);
        $this->assertSame($passwordHash, $user->password);
    }

    public function test_rejects_unknown_role(): void
    {
        $this->artisan('app:create-staff', ['--email' => 'admin@example.com', '--role' => 'superadmin'])
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
