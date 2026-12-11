<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'tagline' => fake()->sentence(8),
            'description' => implode("\n\n", fake()->paragraphs(3)),
            'price' => fake()->numberBetween(5, 50) * 10000,
            'currency' => 'IDR',
            'version' => '1.0.0',
            'status' => Product::STATUS_ACTIVE,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => Product::STATUS_DRAFT]);
    }
}
