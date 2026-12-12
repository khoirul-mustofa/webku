<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductRelease;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Rilis tanpa file sungguhan; test unduhan menyimpan ZIP sendiri ke `file_path`.
 *
 * @extends Factory<ProductRelease>
 */
class ProductReleaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'version' => fake()->unique()->numerify('#.#.#'),
            'notes' => null,
            'released_at' => now()->subDay(),
            'file_path' => fn () => 'releases/test/'.Str::uuid().'.zip',
            'file_name' => 'aplikasi.zip',
            'file_size' => 1024,
            'checksum' => str_repeat('a', 64),
            'watermark_entries' => null,
        ];
    }
}
