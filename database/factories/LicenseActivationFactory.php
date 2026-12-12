<?php

namespace Database\Factories;

use App\Models\License;
use App\Models\LicenseActivation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LicenseActivation>
 */
class LicenseActivationFactory extends Factory
{
    public function definition(): array
    {
        $domain = fake()->unique()->domainName();

        return [
            'license_id' => License::factory(),
            'domain' => $domain,
            'reported_domain' => $domain,
            'app_url' => 'https://'.$domain,
            'app_version' => '3.0.0',
            'last_ip' => fake()->ipv4(),
            'activated_at' => now()->subDays(10),
            'last_checked_at' => now()->subDay(),
        ];
    }

    public function released(): static
    {
        return $this->state(fn () => ['released_at' => now()]);
    }
}
