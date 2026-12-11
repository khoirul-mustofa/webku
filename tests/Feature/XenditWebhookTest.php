<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Events\OrderPaid;
use App\Models\License;
use App\Models\Order;
use App\Models\PaymentWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class XenditWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-rahasia';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.xendit.secret_key' => 'xnd_development_test', 'services.xendit.webhook_token' => self::TOKEN]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sessionPayload(Order $order, string $status, array $overrides = []): array
    {
        return [
            'payment_session_id' => $order->payment_session_id,
            'reference_id' => $order->reference,
            'session_type' => 'PAY',
            'status' => $status,
            'amount' => $order->amount,
            'currency' => $order->currency,
            'payment_id' => $status === 'COMPLETED' ? 'py-abc' : null,
            ...$overrides,
        ];
    }

    private function sendWebhook(Order $order, string $event, string $token = self::TOKEN, array $data = [])
    {
        return $this->postJson('/webhooks/xendit', [
            'event' => $event,
            'business_id' => 'biz',
            'created' => now()->toIso8601ZuluString(),
            'data' => ['payment_session_id' => $order->payment_session_id, 'reference_id' => $order->reference, 'status' => 'COMPLETED', 'amount' => $order->amount, ...$data],
        ], ['x-callback-token' => $token]);
    }

    public function test_invalid_or_missing_token_is_rejected_without_side_effects(): void
    {
        Http::fake();
        $order = Order::factory()->create();

        $this->sendWebhook($order, 'payment_session.completed', 'salah')->assertUnauthorized();
        $this->postJson('/webhooks/xendit', ['event' => 'payment_session.completed'])->assertUnauthorized();

        config(['services.xendit.webhook_token' => null]);
        $this->sendWebhook($order, 'payment_session.completed', '')->assertUnauthorized();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(0, PaymentWebhookEvent::count());
        Http::assertNothingSent();
    }

    public function test_completed_webhook_is_verified_against_xendit_api_and_marks_order_paid_once(): void
    {
        Event::fake([OrderPaid::class]);
        $order = Order::factory()->create();
        Http::fake(['api.xendit.co/sessions/*' => Http::response($this->sessionPayload($order, 'COMPLETED'))]);

        $this->sendWebhook($order, 'payment_session.completed')->assertOk();
        // Duplikat / retry / replay dari Xendit.
        $this->sendWebhook($order, 'payment_session.completed')->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('py-abc', $order->payment_id);
        Event::assertDispatchedTimes(OrderPaid::class, 1);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.xendit.co/sessions/'.$order->payment_session_id);
        $this->assertSame(['processed', 'ignored'], PaymentWebhookEvent::orderBy('id')->pluck('result')->all());
        $this->assertSame(1, $order->license()->count());
    }

    public function test_webhook_body_is_not_trusted_when_xendit_says_session_is_still_active(): void
    {
        $order = Order::factory()->create();
        Http::fake(['api.xendit.co/sessions/*' => Http::response($this->sessionPayload($order, 'ACTIVE'))]);

        $this->sendWebhook($order, 'payment_session.completed')->assertOk();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_amount_or_currency_mismatch_never_marks_order_paid(): void
    {
        $order = Order::factory()->create(['amount' => 250000]);
        Http::fake(['api.xendit.co/sessions/*' => Http::sequence()
            ->push($this->sessionPayload($order, 'COMPLETED', ['amount' => 1000]))
            ->push($this->sessionPayload($order, 'COMPLETED', ['currency' => 'USD']))
            ->push($this->sessionPayload($order, 'COMPLETED', ['reference_id' => 'RI-LAIN']))]);

        $this->sendWebhook($order, 'payment_session.completed')->assertOk();
        $this->sendWebhook($order, 'payment_session.completed')->assertOk();
        $this->sendWebhook($order, 'payment_session.completed')->assertOk();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(['mismatch', 'mismatch', 'mismatch'], PaymentWebhookEvent::pluck('result')->all());
        $this->assertSame(0, License::count());
    }

    public function test_late_expired_event_does_not_undo_a_paid_order(): void
    {
        $order = Order::factory()->paid()->create();
        Http::fake(['api.xendit.co/sessions/*' => Http::response($this->sessionPayload($order, 'EXPIRED'))]);

        $this->sendWebhook($order, 'payment_session.expired')->assertOk();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_expired_event_expires_pending_order_and_late_completion_still_counts(): void
    {
        $order = Order::factory()->create();
        Http::fake(['api.xendit.co/sessions/*' => Http::sequence()
            ->push($this->sessionPayload($order, 'EXPIRED'))
            ->push($this->sessionPayload($order, 'COMPLETED'))]);

        $this->sendWebhook($order, 'payment_session.expired')->assertOk();
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);

        $this->sendWebhook($order, 'payment_session.completed')->assertOk();
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_unknown_session_and_unhandled_events_are_acknowledged_and_logged(): void
    {
        Http::fake();
        $order = Order::factory()->create();

        $this->postJson('/webhooks/xendit', ['event' => 'payment_session.completed', 'data' => ['payment_session_id' => 'ps-tidakada']], ['x-callback-token' => self::TOKEN])->assertOk();
        $this->sendWebhook($order, 'payment.capture')->assertOk();

        Http::assertNothingSent();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame(['ignored', 'ignored'], PaymentWebhookEvent::pluck('result')->all());
    }

    public function test_xendit_api_failure_returns_503_so_the_webhook_is_retried(): void
    {
        $order = Order::factory()->create();
        Http::fake(['api.xendit.co/sessions/*' => Http::response(['error_code' => 'SERVER_ERROR'], 500)]);

        $this->sendWebhook($order, 'payment_session.completed')->assertStatus(503);

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertSame('error', PaymentWebhookEvent::sole()->result);
    }
}
