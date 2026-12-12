<?php

namespace Tests\Feature;

use App\Enums\LicenseEdition;
use App\Enums\LicenseStatus;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Licenses\LicenseIssuer;
use App\Services\Payments\OrderPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

class LicenseTest extends TestCase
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
    private function completedSession(Order $order): array
    {
        return [
            'payment_session_id' => $order->payment_session_id,
            'reference_id' => $order->reference,
            'session_type' => 'PAY',
            'status' => 'COMPLETED',
            'amount' => $order->amount,
            'currency' => $order->currency,
            'payment_id' => 'py-abc',
        ];
    }

    public function test_paid_order_issues_exactly_one_license_with_product_terms(): void
    {
        $this->freezeSecond();
        $product = Product::factory()->create(['activation_limit' => 2, 'version' => '2.1.0', 'app_code' => 'web-school', 'license_edition' => 'pro']);
        $order = Order::factory()->for($product)->create(['product_version' => '2.1.0']);
        $payments = app(OrderPaymentService::class);

        $payments->applySession($order, $this->completedSession($order));
        // Webhook ganda / retry tidak menerbitkan lisensi kedua.
        $payments->applySession($order->fresh(), $this->completedSession($order));

        $license = License::sole();
        $this->assertSame($order->id, $license->order_id);
        $this->assertSame($order->user_id, $license->user_id);
        $this->assertSame(LicenseStatus::Active, $license->status);
        $this->assertSame(2, $license->activation_limit);
        $this->assertSame('2.1.0', $license->product_version);
        $this->assertSame('web-school', $license->app_code);
        $this->assertSame(LicenseEdition::Pro, $license->edition);
        $this->assertNotNull($license->public_id);
        $this->assertTrue($license->updates_until->equalTo($order->fresh()->paid_at->addYear()));
        $this->assertMatchesRegularExpression('/^([2-9A-HJKMNP-Z]{5}-){4}[2-9A-HJKMNP-Z]{5}$/', $license->key);

        // Perubahan produk setelah terjual tidak mengubah lisensi yang sudah terbit.
        $product->update(['activation_limit' => 10]);
        $this->assertSame(2, $license->fresh()->activation_limit);
    }

    public function test_unpaid_order_never_gets_a_license(): void
    {
        $order = Order::factory()->create();

        app(OrderPaymentService::class)->applySession($order, [...$this->completedSession($order), 'status' => 'EXPIRED']);
        $this->assertSame(0, License::count());

        $this->expectException(LogicException::class);
        app(LicenseIssuer::class)->issueFor($order->fresh());
    }

    public function test_customer_sees_only_own_licenses_and_revoked_keys_are_hidden(): void
    {
        $license = License::factory()->create();
        $revoked = License::factory()->revoked()->create(['order_id' => Order::factory()->paid()->for($license->user)]);
        $other = License::factory()->create();

        $this->actingAs($license->user)
            ->get('/akun')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Dashboard')
                ->has('licenses', 2)
                ->where('licenses.0.id', $revoked->id)
                ->where('licenses.0.key', null)
                ->where('licenses.1.key', $license->key))
            ->assertDontSee($other->key);
    }

    public function test_order_page_shows_its_license_to_the_owner(): void
    {
        $license = License::factory()->create();

        $this->actingAs($license->user)
            ->get('/akun/pesanan/'.$license->order->reference)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Orders/Show')
                ->where('license.key', $license->key));

        $this->actingAs(User::factory()->create())
            ->get('/akun/pesanan/'.$license->order->reference)
            ->assertNotFound();
    }

    public function test_only_admins_can_list_licenses_with_masked_keys(): void
    {
        $license = License::factory()->create();
        License::factory()->create();

        $this->actingAs(User::factory()->create())->get('/admin/licenses')->assertForbidden();
        $this->actingAs(User::factory()->editor()->create())->get('/admin/licenses')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/licenses?q='.strtolower($license->key))
            ->assertOk()
            ->assertDontSee($license->key)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Licenses/Index')
                ->has('licenses.data', 1)
                ->where('licenses.data.0.id', $license->id)
                ->where('licenses.data.0.maskedKey', '*****-*****-*****-*****-'.substr($license->key, -5)));
    }
}
