<?php

namespace Tests\Feature\Admin;

use App\Enums\LicenseEdition;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Aplikasi Kasir',
            'slug' => '',
            'tagline' => 'Kasir untuk UMKM',
            'description' => 'Deskripsi **produk**.',
            'price' => 149000,
            'version' => '1.0.0',
            'meta_title' => '',
            'meta_description' => '',
            'status' => Product::STATUS_ACTIVE,
            ...$overrides,
        ];
    }

    public function test_index_lists_products_with_formatted_price(): void
    {
        $product = Product::factory()->create(['name' => 'Aplikasi Kasir', 'price' => 149000]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Products/Index')
                ->where('products.data.0.name', 'Aplikasi Kasir')
                ->where('products.data.0.price', $product->formattedPrice()));
    }

    public function test_admin_can_create_product_in_idr(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/products', $this->validPayload(['currency' => 'USD']))
            ->assertSessionHasNoErrors();

        $product = Product::sole();
        $this->assertSame('aplikasi-kasir', $product->slug);
        $this->assertSame(149000, $product->price);
        $this->assertSame('IDR', $product->currency);
        $this->get(route('products.show', $product->slug))->assertOk();
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function invalidPrices(): array
    {
        return [
            'kosong' => ['', 'Harga wajib diisi.'],
            'desimal' => ['149000.50', 'Harga harus berupa bilangan bulat.'],
            'negatif' => [-1, 'Harga minimal 0.'],
            'terlalu besar' => [1000000001, 'Harga maksimal 1000000000.'],
        ];
    }

    #[DataProvider('invalidPrices')]
    public function test_store_rejects_invalid_price(mixed $price, string $message): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/products', $this->validPayload(['price' => $price]))
            ->assertSessionHasErrors(['price' => $message]);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_can_update_and_deactivate_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/products/'.$product->id, $this->validPayload([
                'slug' => $product->slug,
                'price' => 99000,
                'status' => Product::STATUS_DRAFT,
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(99000, $product->fresh()->price);
        $this->get(route('products.show', $product->slug))->assertNotFound();
    }

    public function test_activation_limit_is_optional_and_must_be_positive(): void
    {
        $product = Product::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, $this->validPayload(['slug' => $product->slug, 'activation_limit' => 3]))
            ->assertSessionHasNoErrors();
        $this->assertSame(3, $product->fresh()->activation_limit);

        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, $this->validPayload(['slug' => $product->slug, 'activation_limit' => '']))
            ->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->activation_limit);

        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, $this->validPayload(['slug' => $product->slug, 'activation_limit' => 0]))
            ->assertSessionHasErrors('activation_limit');
    }

    public function test_app_code_requires_an_edition_and_edition_is_dropped_without_app_code(): void
    {
        $product = Product::factory()->create();
        $admin = User::factory()->admin()->create();
        $payload = fn (array $overrides): array => $this->validPayload(['slug' => $product->slug, ...$overrides]);

        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, $payload(['app_code' => 'web-school', 'license_edition' => '']))
            ->assertSessionHasErrors('license_edition');

        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, $payload(['app_code' => 'web-school', 'license_edition' => 'lite']))
            ->assertSessionHasNoErrors();
        $this->assertSame(LicenseEdition::Lite, $product->fresh()->license_edition);

        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, $payload(['app_code' => '', 'license_edition' => 'pro']))
            ->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->app_code);
        $this->assertNull($product->fresh()->license_edition);
    }

    public function test_sale_price_must_be_cheaper_and_its_end_is_stored_in_utc(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/products', $this->validPayload(['sale_price' => 149000]))
            ->assertSessionHasErrors(['sale_price' => 'Harga promo harus lebih murah dari harga normal.']);

        $this->actingAs($admin)
            ->post('/admin/products', $this->validPayload(['sale_price' => 99000, 'sale_ends_at' => now('Asia/Jakarta')->subHour()->format('Y-m-d\TH:i')]))
            ->assertSessionHasErrors('sale_ends_at');

        $end = now('Asia/Jakarta')->addDays(3)->startOfMinute();

        $this->actingAs($admin)
            ->post('/admin/products', $this->validPayload(['sale_price' => 99000, 'sale_ends_at' => $end->format('Y-m-d\TH:i')]))
            ->assertSessionHasNoErrors();

        $product = Product::sole();
        $this->assertSame(99000, $product->sale_price);
        $this->assertTrue($product->sale_ends_at->equalTo($end));
        $this->assertSame('UTC', $product->sale_ends_at->timezoneName);
        $this->assertTrue($product->isOnSale());
    }

    public function test_clearing_the_sale_price_also_clears_its_end(): void
    {
        $product = Product::factory()->create(['price' => 149000, 'sale_price' => 99000, 'sale_ends_at' => now()->addDay()]);

        $this->actingAs(User::factory()->admin()->create())
            ->put('/admin/products/'.$product->id, $this->validPayload(['slug' => $product->slug, 'sale_price' => null, 'sale_ends_at' => now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i')]))
            ->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertNull($product->sale_price);
        $this->assertNull($product->sale_ends_at);
    }

    public function test_admin_can_delete_product(): void
    {
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->delete('/admin/products/'.$product->id)
            ->assertRedirect('/admin/products');

        $this->assertModelMissing($product);
    }

    public function test_editor_cannot_create_product(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/products', $this->validPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('products', 0);
    }
}
