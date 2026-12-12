<?php

namespace Tests\Feature;

use App\Enums\LicenseEdition;
use App\Enums\LicenseStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderPaidNotification;
use App\Notifications\OrderRefundedNotification;
use App\Services\Payments\OrderPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LicenseUpgradeTest extends TestCase
{
    use RefreshDatabase;

    private Product $lite;

    private Product $pro;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        config(['services.xendit.secret_key' => 'xnd_development_test']);

        $this->lite = Product::factory()->create(['name' => 'Web School Lite', 'price' => 299000, 'app_code' => 'web-school', 'license_edition' => LicenseEdition::Lite]);
        $this->pro = Product::factory()->create(['name' => 'Web School Pro', 'price' => 749000, 'version' => '3.0.0', 'app_code' => 'web-school', 'license_edition' => LicenseEdition::Pro]);
    }

    private function liteLicense(array $attributes = []): License
    {
        $order = Order::factory()->paid()->create(['product_id' => $this->lite->id]);

        return License::factory()->forApp('web-school', LicenseEdition::Lite)->create(['order_id' => $order->id, ...$attributes]);
    }

    private function fakeCreateSession(): void
    {
        Http::fake([
            'api.xendit.co/sessions' => fn (Request $request) => Http::response([
                'payment_session_id' => 'ps-upgrade000000000000000000',
                'reference_id' => $request['reference_id'],
                'status' => 'ACTIVE',
                'amount' => $request['amount'],
                'currency' => 'IDR',
                'expires_at' => now()->addDay()->toIso8601ZuluString(),
                'payment_link_url' => 'https://checkout-staging.xendit.co/sessions/upgrade',
            ], 201),
        ]);
    }

    private function upgradeOrder(License $license, array $attributes = []): Order
    {
        return Order::factory()->create([
            'type' => OrderType::Upgrade,
            'user_id' => $license->user_id,
            'product_id' => $this->pro->id,
            'target_license_id' => $license->id,
            'amount' => 450000,
            ...$attributes,
        ]);
    }

    private function pay(Order $order): void
    {
        app(OrderPaymentService::class)->applySession($order, [
            'payment_session_id' => $order->payment_session_id,
            'reference_id' => $order->reference,
            'session_type' => 'PAY',
            'status' => 'COMPLETED',
            'amount' => $order->amount,
            'currency' => $order->currency,
            'payment_id' => 'py-upgrade',
        ]);
    }

    public function test_account_offers_the_upgrade_at_the_price_difference_only_for_active_lite_licenses(): void
    {
        $license = $this->liteLicense();
        License::factory()->forApp('web-school', LicenseEdition::Lite)->revoked()->create(['user_id' => $license->user_id]);
        License::factory()->forApp('web-school', LicenseEdition::Pro)->create(['user_id' => $license->user_id]);

        $this->actingAs($license->user)
            ->get('/akun')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Dashboard')
                ->has('licenses', 3)
                ->where('licenses', fn ($licenses) => collect($licenses)->whereNotNull('upgrade')->count() === 1)
                ->where('licenses', fn ($licenses) => str_contains(collect($licenses)->firstWhere('id', $license->id)['upgrade']['price'], '450.000')));
    }

    public function test_no_upgrade_is_offered_while_the_pro_product_is_not_active(): void
    {
        $license = $this->liteLicense();
        $this->pro->update(['status' => Product::STATUS_DRAFT]);

        $this->actingAs($license->user)
            ->get('/akun')
            ->assertInertia(fn (Assert $page) => $page->where('licenses.0.upgrade', null));

        $this->actingAs($license->user)
            ->post('/akun/lisensi/'.$license->id.'/upgrade')
            ->assertSessionHas('error');
        $this->assertSame(0, Order::where('type', OrderType::Upgrade)->count());
    }

    public function test_upgrade_checkout_charges_the_difference_from_the_database_and_reuses_the_pending_order(): void
    {
        $this->fakeCreateSession();
        $this->pro->update(['sale_price' => 549000]);
        $license = $this->liteLicense();

        $this->actingAs($license->user)
            ->post('/akun/lisensi/'.$license->id.'/upgrade', ['amount' => 1], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://checkout-staging.xendit.co/sessions/upgrade');

        $order = Order::where('type', OrderType::Upgrade)->sole();
        $this->assertSame(250000, $order->amount);
        $this->assertSame($license->id, $order->target_license_id);
        $this->assertSame($this->pro->id, $order->product_id);
        $this->assertSame('Upgrade ke Web School Pro', $order->product_name);
        Http::assertSent(fn (Request $request) => $request['amount'] === 250000);

        $this->actingAs($license->user)->post('/akun/lisensi/'.$license->id.'/upgrade', [], ['X-Inertia' => 'true'])->assertStatus(409);
        $this->assertSame(1, Order::where('type', OrderType::Upgrade)->count());
    }

    public function test_customer_cannot_upgrade_someone_elses_license(): void
    {
        $license = $this->liteLicense();

        $this->actingAs(User::factory()->create())
            ->post('/akun/lisensi/'.$license->id.'/upgrade')
            ->assertNotFound();
    }

    public function test_paid_upgrade_turns_the_same_license_into_pro_once(): void
    {
        $license = $this->liteLicense(['updates_until' => now()->addMonths(2)]);
        LicenseActivation::factory()->create(['license_id' => $license->id]);
        $key = $license->key;
        $order = $this->upgradeOrder($license);

        $this->pay($order);
        $this->pay($order->fresh());

        $license->refresh();
        $this->assertSame(LicenseEdition::Pro, $license->edition);
        $this->assertSame($this->pro->id, $license->product_id);
        $this->assertSame('Web School Pro', $license->product_name);
        $this->assertSame('3.0.0', $license->product_version);
        $this->assertSame($key, $license->key);
        $this->assertSame(1, $license->activeActivations()->count());
        $this->assertTrue($license->updates_until->greaterThan(now()->addMonths(11)));
        $this->assertSame(0, License::where('order_id', $order->id)->count());
        $this->assertSame('lite', $order->fresh()->license_changes['before']['edition']);

        Notification::assertSentToTimes($license->user, OrderPaidNotification::class, 1);
        Notification::assertSentTo($license->user, OrderPaidNotification::class, function (OrderPaidNotification $notification) use ($license): bool {
            $mail = $notification->toMail($license->user)->render();

            return str_contains(strip_tags($mail), 'Lisensi Anda sekarang edisi Pro') && ! str_contains($mail, $license->key);
        });
    }

    public function test_upgrade_keeps_a_longer_update_period(): void
    {
        $until = now()->addMonths(20)->startOfSecond();
        $license = $this->liteLicense(['updates_until' => $until]);

        $this->pay($this->upgradeOrder($license));

        $this->assertTrue($license->fresh()->updates_until->equalTo($until));
    }

    public function test_upgrade_paid_for_a_license_that_is_no_longer_lite_is_not_applied_and_flagged(): void
    {
        $license = $this->liteLicense();
        $order = $this->upgradeOrder($license);
        $license->forceFill(['status' => LicenseStatus::Revoked, 'revoked_at' => now()])->save();

        $this->pay($order);

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertNull($order->fresh()->license_changes);
        $this->assertSame(LicenseEdition::Lite, $license->fresh()->edition);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/orders/'.$order->reference)
            ->assertInertia(fn (Assert $page) => $page->where('order.licenseChangeNotApplied', true)->where('order.type', 'upgrade'));
    }

    public function test_refunding_an_upgrade_returns_the_license_to_lite_without_revoking_it(): void
    {
        $until = now()->addMonths(2)->startOfSecond();
        $license = $this->liteLicense(['updates_until' => $until]);
        $order = $this->upgradeOrder($license);
        $this->pay($order);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/orders/'.$order->reference.'/refund', ['reason' => 'Salah beli', 'confirm' => true])
            ->assertSessionHasNoErrors();

        $license->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(LicenseStatus::Active, $license->status);
        $this->assertSame(LicenseEdition::Lite, $license->edition);
        $this->assertSame($this->lite->id, $license->product_id);
        $this->assertTrue($license->updates_until->equalTo($until));
        $this->assertSame(['from' => 'Pro', 'to' => 'Lite'], AuditLog::where('action', 'order.refunded')->sole()->changes['license']);

        Notification::assertSentTo($license->user, OrderRefundedNotification::class, fn (OrderRefundedNotification $notification) => str_contains(
            $notification->toMail($license->user)->render(), 'kembali ke edisi Lite',
        ));
    }
}
