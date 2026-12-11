<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReconcilePendingOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.xendit.secret_key' => 'xnd_development_test']);
    }

    /**
     * @return array<string, mixed>
     */
    private function xenditSession(Order $order, string $status): array
    {
        return [
            'payment_session_id' => $order->payment_session_id,
            'reference_id' => $order->reference,
            'session_type' => 'PAY',
            'status' => $status,
            'amount' => $order->amount,
            'currency' => $order->currency,
            'payment_id' => $status === 'COMPLETED' ? 'py-abc' : null,
        ];
    }

    public function test_old_pending_orders_are_synced_from_xendit_and_fresh_ones_are_left_alone(): void
    {
        $paidAtXendit = Order::factory()->create(['created_at' => now()->subMinutes(30)]);
        $expiredAtXendit = Order::factory()->create(['created_at' => now()->subDay(), 'expires_at' => now()->subMinute()]);
        $fresh = Order::factory()->create(['created_at' => now()->subMinutes(2)]);
        $alreadyPaid = Order::factory()->paid()->create(['created_at' => now()->subHour()]);
        Http::fake([
            'api.xendit.co/sessions/'.$paidAtXendit->payment_session_id => Http::response($this->xenditSession($paidAtXendit, 'COMPLETED')),
            'api.xendit.co/sessions/'.$expiredAtXendit->payment_session_id => Http::response($this->xenditSession($expiredAtXendit, 'EXPIRED')),
        ]);

        $this->artisan('orders:reconcile')->assertSuccessful();

        $this->assertSame(OrderStatus::Paid, $paidAtXendit->fresh()->status);
        $this->assertSame(1, $paidAtXendit->license()->count());
        $this->assertSame(OrderStatus::Expired, $expiredAtXendit->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $fresh->fresh()->status);
        Http::assertSentCount(2);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), $fresh->payment_session_id)
            || str_contains($request->url(), $alreadyPaid->payment_session_id));
    }

    public function test_gateway_error_on_one_order_does_not_stop_the_others(): void
    {
        $broken = Order::factory()->create(['created_at' => now()->subHours(2)]);
        $ok = Order::factory()->create(['created_at' => now()->subHour()]);
        Http::fake([
            'api.xendit.co/sessions/'.$broken->payment_session_id => Http::response(['message' => 'error'], 500),
            'api.xendit.co/sessions/'.$ok->payment_session_id => Http::response($this->xenditSession($ok, 'COMPLETED')),
        ]);

        $this->artisan('orders:reconcile')->assertFailed();

        $this->assertSame(OrderStatus::Pending, $broken->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $ok->fresh()->status);
    }

    public function test_order_without_session_expires_only_after_its_deadline(): void
    {
        Http::fake();
        $stale = Order::factory()->create(['payment_session_id' => null, 'created_at' => now()->subDays(2), 'expires_at' => now()->subDay()]);
        $open = Order::factory()->create(['payment_session_id' => null, 'created_at' => now()->subHour()]);

        $this->artisan('orders:reconcile')->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $stale->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $open->fresh()->status);
        Http::assertNothingSent();
    }
}
