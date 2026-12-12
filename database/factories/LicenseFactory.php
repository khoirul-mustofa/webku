<?php

namespace Database\Factories;

use App\Enums\LicenseEdition;
use App\Enums\LicenseStatus;
use App\Models\License;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<License>
 */
class LicenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'key' => fn () => License::newKey(),
            'order_id' => Order::factory()->paid(),
            'user_id' => fn (array $attributes) => Order::find($attributes['order_id'])->user_id,
            'product_id' => fn (array $attributes) => Order::find($attributes['order_id'])->product_id,
            'product_name' => fn (array $attributes) => Order::find($attributes['order_id'])->product_name,
            'product_version' => '1.0.0',
            'activation_limit' => 3,
            'updates_until' => now()->addYear(),
            'status' => LicenseStatus::Active,
        ];
    }

    /** Lisensi aplikasi yang memakai server lisensi (ADR 0006). */
    public function forApp(string $appCode = 'web-school', LicenseEdition $edition = LicenseEdition::Pro, ?int $activationLimit = 1): static
    {
        return $this->state(fn () => ['app_code' => $appCode, 'edition' => $edition, 'activation_limit' => $activationLimit]);
    }

    public function revoked(): static
    {
        return $this->state(fn () => ['status' => LicenseStatus::Revoked, 'revoked_at' => now()]);
    }
}
