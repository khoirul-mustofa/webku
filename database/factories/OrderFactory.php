<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => Order::newReference(),
            'user_id' => User::factory(),
            'product_id' => Product::factory(),
            'product_name' => fn (array $attributes) => Product::find($attributes['product_id'])?->name ?? 'Produk',
            'product_version' => '1.0.0',
            'amount' => fn (array $attributes) => Product::find($attributes['product_id'])?->price ?? 150000,
            'currency' => 'IDR',
            'status' => OrderStatus::Pending,
            'payment_session_id' => 'ps-'.fake()->unique()->regexify('[0-9a-f]{24}'),
            'payment_url' => 'https://checkout-staging.xendit.co/sessions/test',
            'expires_at' => now()->addDay(),
        ];
    }

    public function paid(): static
    {
        return $this->state(fn () => ['status' => OrderStatus::Paid, 'paid_at' => now()]);
    }
}
