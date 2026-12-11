<?php

namespace Tests\Feature;

use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Notifications\OrderPaidNotification;
use App\Services\Payments\OrderPaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OrderPaidNotificationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_buyer_gets_one_confirmation_email_with_the_license_key(): void
    {
        Notification::fake();
        $product = Product::factory()->create(['activation_limit' => 3]);
        $order = Order::factory()->for($product)->create();
        $payments = app(OrderPaymentService::class);

        $payments->applySession($order, $this->completedSession($order));
        // Webhook ganda / sinkron dari halaman pesanan tidak mengirim email kedua.
        $payments->applySession($order->fresh(), $this->completedSession($order));

        Notification::assertSentToTimes($order->user, OrderPaidNotification::class, 1);
        Notification::assertSentTo($order->user, function (OrderPaidNotification $notification) use ($order): bool {
            $mail = $notification->toMail($order->user);
            $text = implode("\n", $mail->introLines);

            return $notification instanceof ShouldQueue
                && str_contains($text, License::sole()->key)
                && str_contains($text, $order->reference)
                && str_contains($text, '3 perangkat')
                && $mail->actionUrl === route('account.orders.show', $order);
        });
    }

    public function test_revoked_license_key_is_not_emailed(): void
    {
        $license = License::factory()->revoked()->create();

        $mail = (new OrderPaidNotification($license->order))->toMail($license->user);

        $this->assertStringNotContainsString($license->key, implode("\n", [...$mail->introLines, ...$mail->outroLines]));
    }

    public function test_unpaid_session_sends_no_email(): void
    {
        Notification::fake();
        $order = Order::factory()->create();

        app(OrderPaymentService::class)->applySession($order, [...$this->completedSession($order), 'status' => 'EXPIRED']);

        Notification::assertNothingSent();
    }
}
