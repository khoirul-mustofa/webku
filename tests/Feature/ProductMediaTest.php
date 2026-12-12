<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
    }

    /** Path berpola hasil ImageUploader yang benar-benar ada di disk. */
    private function uploaded(string $extension = 'webp'): string
    {
        $path = 'uploads/2026/12/'.Str::uuid().'.'.$extension;
        Storage::disk('public')->put($path, 'gambar');

        return $path;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Rakit Kasir',
            'slug' => '',
            'tagline' => 'Kasir untuk UMKM',
            'description' => 'Deskripsi produk.',
            'price' => 299000,
            'version' => '2.0.1',
            'status' => Product::STATUS_ACTIVE,
            ...$overrides,
        ];
    }

    public function test_admin_saves_icon_and_ordered_gallery(): void
    {
        $icon = $this->uploaded('png');
        [$first, $second] = [$this->uploaded(), $this->uploaded('jpg')];
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.products.update', $product), $this->payload([
                'icon_image' => $icon,
                'gallery' => [
                    ['path' => $second, 'alt' => '  Laporan penjualan  '],
                    ['path' => $first, 'alt' => ''],
                ],
            ]))
            ->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame($icon, $product->icon_image);
        $this->assertSame([
            ['path' => $second, 'alt' => 'Laporan penjualan'],
            ['path' => $first, 'alt' => null],
        ], $product->gallery);
        $this->assertArrayHasKey('gallery', AuditLog::where('action', 'product.updated')->sole()->changes);
    }

    public function test_removing_every_image_stores_null_gallery(): void
    {
        $product = Product::factory()->create(['gallery' => [['path' => $this->uploaded(), 'alt' => null]]]);

        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.products.update', $product), $this->payload(['gallery' => []]))
            ->assertSessionHasNoErrors();

        $this->assertNull($product->refresh()->gallery);
    }

    /**
     * @return array<string, array{0: \Closure, 1: string}>
     */
    public static function invalidMedia(): array
    {
        return [
            'ikon di luar folder upload' => [fn () => ['icon_image' => '../.env'], 'icon_image'],
            'ikon yang tidak ada di disk' => [fn () => ['icon_image' => 'uploads/2026/12/'.Str::uuid().'.png'], 'icon_image'],
            'path galeri sembarang' => [fn () => ['gallery' => [['path' => 'storage/rahasia.jpg', 'alt' => null]]], 'gallery.0.path'],
            'alt terlalu panjang' => [fn (self $test) => ['gallery' => [['path' => $test->uploaded(), 'alt' => str_repeat('a', 151)]]], 'gallery.0.alt'],
            'gambar ganda' => [function (self $test) {
                $path = $test->uploaded();

                return ['gallery' => [['path' => $path, 'alt' => null], ['path' => $path, 'alt' => null]]];
            }, 'gallery.1.path'],
            'lebih dari batas' => [fn (self $test) => ['gallery' => array_map(
                fn () => ['path' => $test->uploaded(), 'alt' => null],
                range(1, Product::GALLERY_LIMIT + 1),
            )], 'gallery'],
        ];
    }

    #[DataProvider('invalidMedia')]
    public function test_rejects_invalid_media(\Closure $media, string $errorKey): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.products.store'), $this->payload($media($this)))
            ->assertSessionHasErrors($errorKey);

        $this->assertSame(0, Product::count());
    }

    public function test_product_page_shows_gallery_and_uses_first_screenshot_for_sharing(): void
    {
        $first = $this->uploaded();
        $second = $this->uploaded();
        $product = Product::factory()->create([
            'name' => 'Rakit Kasir',
            'icon_image' => $icon = $this->uploaded('png'),
            'gallery' => [['path' => $first, 'alt' => 'Layar kasir'], ['path' => $second, 'alt' => null]],
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('<meta property="og:image" content="'.url('/storage/'.$first).'">', false)
            ->assertSee('"screenshot":["'.url('/storage/'.$first).'","'.url('/storage/'.$second).'"]', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Products/Show')
                ->where('product.iconUrl', '/storage/'.$icon)
                ->where('product.gallery', [
                    ['url' => '/storage/'.$first, 'thumbUrl' => '/storage/'.$first, 'alt' => 'Layar kasir'],
                    ['url' => '/storage/'.$second, 'thumbUrl' => '/storage/'.$second, 'alt' => 'Tampilan Rakit Kasir 2'],
                ]));

        $this->get(route('products.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.data.0.coverUrl', '/storage/'.$first)
                ->missing('products.data.0.gallery'));
    }

    public function test_product_without_media_has_no_images(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertDontSee('"screenshot"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->where('product.iconUrl', null)
                ->where('product.coverUrl', null)
                ->where('product.gallery', []));
    }
}
