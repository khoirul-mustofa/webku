<?php

namespace Tests\Feature;

use App\Enums\LicenseStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LicenseRenewalReminderNotification;
use App\Notifications\OrderPaidNotification;
use App\Notifications\OrderRefundedNotification;
use App\Services\Payments\OrderPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LicenseRenewalTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
        config(['services.xendit.secret_key' => 'xnd_development_test']);

        $this->product = Product::factory()->create(['name' => 'Web School Pro', 'price' => 749000, 'renewal_price' => 199000]);
    }

    private function license(array $attributes = []): License
    {
        $order = Order::factory()->paid()->create(['product_id' => $this->product->id]);

        return License::factory()->create(['order_id' => $order->id, ...$attributes]);
    }

    private function renewalOrder(License $license): Order
    {
        return Order::factory()->create([
            'type' => OrderType::Renewal,
            'user_id' => $license->user_id,
            'product_id' => $this->product->id,
            'target_license_id' => $license->id,
            'amount' => 199000,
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
            'payment_id' => 'py-renewal',
        ]);
    }

    public function test_renewal_is_offered_only_near_or_after_the_end_of_updates_when_the_product_sells_it(): void
    {
        $soon = $this->license(['updates_until' => now()->addDays(30)]);
        $this->license(['user_id' => $soon->user_id, 'updates_until' => now()->addMonths(6)]);
        $this->license(['user_id' => $soon->user_id, 'updates_until' => now()->subDay(), 'status' => LicenseStatus::Revoked]);
        $otherProduct = Product::factory()->create(['renewal_price' => null]);
        License::factory()->create(['user_id' => $soon->user_id, 'product_id' => $otherProduct->id, 'updates_until' => now()->subDay()]);

        $this->actingAs($soon->user)
            ->get('/akun')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('licenses', fn ($licenses) => collect($licenses)->whereNotNull('renewal')->pluck('id')->all() === [$soon->id])
                ->where('licenses', fn ($licenses) => str_contains(collect($licenses)->firstWhere('id', $soon->id)['renewal']['price'], '199.000')));
    }

    public function test_renewal_checkout_charges_the_renewal_price_from_the_database(): void
    {
        Http::fake([
            'api.xendit.co/sessions' => fn (Request $request) => Http::response([
                'payment_session_id' => 'ps-renewal000000000000000000',
                'reference_id' => $request['reference_id'],
                'status' => 'ACTIVE',
                'amount' => $request['amount'],
                'currency' => 'IDR',
                'expires_at' => now()->addDay()->toIso8601ZuluString(),
                'payment_link_url' => 'https://checkout-staging.xendit.co/sessions/renewal',
            ], 201),
        ]);
        $license = $this->license(['updates_until' => now()->subMonth()]);

        $this->actingAs($license->user)
            ->post('/akun/lisensi/'.$license->id.'/perpanjang', ['amount' => 1], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://checkout-staging.xendit.co/sessions/renewal');

        $order = Order::where('type', OrderType::Renewal)->sole();
        $this->assertSame(199000, $order->amount);
        $this->assertSame($license->id, $order->target_license_id);
        $this->assertSame('Perpanjangan update Web School Pro', $order->product_name);
    }

    public function test_renewal_is_refused_too_early_and_for_someone_elses_license(): void
    {
        $license = $this->license(['updates_until' => now()->addMonths(6)]);

        $this->actingAs($license->user)
            ->post('/akun/lisensi/'.$license->id.'/perpanjang')
            ->assertSessionHas('error');

        $this->actingAs(User::factory()->create())
            ->post('/akun/lisensi/'.$license->id.'/perpanjang')
            ->assertNotFound();

        $this->assertSame(0, Order::where('type', OrderType::Renewal)->count());
    }

    public function test_paid_renewal_adds_a_year_to_the_remaining_period_once(): void
    {
        $until = now()->addDays(20)->startOfSecond();
        $license = $this->license(['updates_until' => $until]);
        $order = $this->renewalOrder($license);

        $this->pay($order);
        $this->pay($order->fresh());

        $this->assertTrue($license->fresh()->updates_until->equalTo($until->copy()->addYear()));
        Notification::assertSentToTimes($license->user, OrderPaidNotification::class, 1);
        Notification::assertSentTo($license->user, OrderPaidNotification::class, fn (OrderPaidNotification $notification) => str_contains(
            strip_tags($notification->toMail($license->user)->render()), 'Masa update lisensi Anda diperpanjang',
        ));
    }

    public function test_renewal_after_the_period_ended_counts_from_the_payment_date(): void
    {
        $license = $this->license(['updates_until' => now()->subMonths(3)]);

        $this->pay($this->renewalOrder($license));

        $this->assertTrue($license->fresh()->updates_until->between(now()->addYear()->subMinute(), now()->addYear()->addMinute()));
    }

    public function test_refunding_a_renewal_restores_the_previous_period(): void
    {
        $until = now()->addDays(20)->startOfSecond();
        $license = $this->license(['updates_until' => $until]);
        $order = $this->renewalOrder($license);
        $this->pay($order);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/orders/'.$order->reference.'/refund', ['reason' => 'Batal perpanjang'])
            ->assertSessionHasNoErrors();

        $license->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(LicenseStatus::Active, $license->status);
        $this->assertTrue($license->updates_until->equalTo($until));
        Notification::assertSentTo($license->user, OrderRefundedNotification::class, fn (OrderRefundedNotification $notification) => str_contains(
            strip_tags($notification->toMail($license->user)->render()), 'kembali ke tanggal sebelum perpanjangan',
        ));
    }

    public function test_reminder_is_sent_once_per_update_period(): void
    {
        $due = $this->license(['updates_until' => now()->addDays(10)]);
        $this->license(['updates_until' => now()->addDays(40)]);
        $this->license(['updates_until' => now()->addDays(5), 'status' => LicenseStatus::Revoked]);

        $this->artisan('licenses:remind-renewal')->assertSuccessful();
        $this->artisan('licenses:remind-renewal')->assertSuccessful();

        Notification::assertSentTimes(LicenseRenewalReminderNotification::class, 1);
        Notification::assertSentTo($due->user, LicenseRenewalReminderNotification::class, fn (LicenseRenewalReminderNotification $notification) => str_contains(
            strip_tags($notification->toMail($due->user)->render()), '199.000',
        ));

        // Masa update baru (setelah perpanjangan) mendapat pengingat lagi saat mendekati akhir.
        $due->forceFill(['updates_until' => now()->addDays(12)])->save();
        $this->artisan('licenses:remind-renewal')->assertSuccessful();
        Notification::assertSentTimes(LicenseRenewalReminderNotification::class, 2);
    }
}
