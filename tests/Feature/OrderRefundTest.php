<?php

namespace Tests\Feature;

use App\Enums\LicenseStatus;
use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderRefundedNotification;
use App\Services\Licenses\LicenseIssuer;
use App\Services\Payments\OrderPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderRefundTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
    }

    private function paidOrderWithLicense(array $attributes = []): Order
    {
        $order = Order::factory()->paid()->create($attributes);
        app(LicenseIssuer::class)->issueFor($order);

        return $order;
    }

    public function test_admin_records_refund_which_revokes_license_audits_and_emails_buyer(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->paidOrderWithLicense();

        $this->actingAs($admin)
            ->post('/admin/orders/'.$order->reference.'/refund', ['reason' => 'Permintaan pembeli lewat email'])
            ->assertRedirect('/admin/orders/'.$order->reference)
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertNotNull($order->refunded_at);
        $this->assertSame('Permintaan pembeli lewat email', $order->refund_reason);
        $this->assertSame(LicenseStatus::Revoked, $order->license->status);
        $this->assertNotNull($order->license->revoked_at);

        $log = AuditLog::sole();
        $this->assertSame('order.refunded', $log->action);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($order->reference, $log->subject_label);
        $this->assertSame(['from' => 'paid', 'to' => 'refunded'], $log->changes['status']);
        $this->assertSame(['from' => 'aktif', 'to' => 'dicabut'], $log->changes['license']);
        Notification::assertSentTo($order->user, OrderRefundedNotification::class);
    }

    public function test_only_admins_can_refund(): void
    {
        $order = $this->paidOrderWithLicense();

        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/orders/'.$order->reference.'/refund', ['reason' => 'Coba refund'])
            ->assertForbidden();
        $this->actingAs($order->user)
            ->post('/admin/orders/'.$order->reference.'/refund', ['reason' => 'Coba refund'])
            ->assertForbidden();

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(0, AuditLog::count());
        Notification::assertNothingSent();
    }

    public function test_unpaid_or_already_refunded_orders_cannot_be_refunded_and_reason_is_required(): void
    {
        $admin = User::factory()->admin()->create();
        $pending = Order::factory()->create();
        $paid = $this->paidOrderWithLicense();

        $this->actingAs($admin)->post('/admin/orders/'.$paid->reference.'/refund', ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post('/admin/orders/'.$pending->reference.'/refund', ['reason' => 'Refund order pending'])->assertSessionHasErrors('reason');

        $this->actingAs($admin)->post('/admin/orders/'.$paid->reference.'/refund', ['reason' => 'Refund pertama'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/admin/orders/'.$paid->reference.'/refund', ['reason' => 'Refund kedua'])->assertSessionHasErrors('reason');

        $this->assertSame(OrderStatus::Pending, $pending->fresh()->status);
        $this->assertSame('Refund pertama', $paid->fresh()->refund_reason);
        $this->assertSame(1, AuditLog::count());
    }

    public function test_late_completed_webhook_does_not_undo_a_refund(): void
    {
        $order = $this->paidOrderWithLicense();
        app(OrderPaymentService::class)->refund($order, 'Permintaan pembeli', User::factory()->admin()->create());

        $result = app(OrderPaymentService::class)->applySession($order->fresh(), [
            'payment_session_id' => $order->payment_session_id,
            'reference_id' => $order->reference,
            'session_type' => 'PAY',
            'status' => 'COMPLETED',
            'amount' => $order->amount,
            'currency' => $order->currency,
        ]);

        $this->assertSame(OrderPaymentService::RESULT_IGNORED, $result);
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertSame(LicenseStatus::Revoked, $order->license()->sole()->status);
    }

    public function test_order_detail_offers_refund_only_for_paid_orders_and_flags_late_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $late = $this->paidOrderWithLicense(['paid_at' => now()->subDays(8)]);
        $pending = Order::factory()->create();

        $this->actingAs(User::factory()->editor()->create())->get('/admin/orders/'.$late->reference)->assertForbidden();

        $this->actingAs($admin)->get('/admin/orders/'.$late->reference)
            ->assertOk()
            ->assertDontSee($late->license->key)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Orders/Show')
                ->where('order.reference', $late->reference)
                ->where('order.refundWindowPassed', true)
                ->where('license.status', 'active')
                ->where('refundUrl', route('admin.orders.refund', $late)));

        $this->actingAs($admin)->get('/admin/orders/'.$pending->reference)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('refundUrl', null)->where('license', null));
    }
}
