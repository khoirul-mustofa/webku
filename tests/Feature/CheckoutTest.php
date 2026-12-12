<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.xendit.secret_key' => 'xnd_development_test', 'services.xendit.webhook_token' => 'token-rahasia']);
    }

    private function fakeCreateSession(string $sessionId = 'ps-aaaaaaaaaaaaaaaaaaaaaaaa'): void
    {
        Http::fake([
            'api.xendit.co/sessions' => fn (Request $request) => Http::response([
                'payment_session_id' => $sessionId,
                'reference_id' => $request['reference_id'],
                'status' => 'ACTIVE',
                'amount' => $request['amount'],
                'currency' => 'IDR',
                'expires_at' => now()->addDay()->toIso8601ZuluString(),
                'payment_link_url' => 'https://checkout-staging.xendit.co/sessions/'.$sessionId,
            ], 201),
        ]);
    }

    public function test_customer_checkout_creates_order_from_database_price_and_redirects_to_xendit(): void
    {
        $this->fakeCreateSession();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 250000, 'name' => 'Aplikasi Kasir']);

        $this->actingAs($customer)
            ->post('/produk/'.$product->slug.'/beli', ['amount' => 1000, 'price' => 1], ['X-Inertia' => 'true'])
            ->assertStatus(409)
            ->assertHeader('X-Inertia-Location', 'https://checkout-staging.xendit.co/sessions/ps-aaaaaaaaaaaaaaaaaaaaaaaa');

        $order = Order::sole();
        $this->assertSame(250000, $order->amount);
        $this->assertSame('IDR', $order->currency);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame('Aplikasi Kasir', $order->product_name);
        $this->assertSame('ps-aaaaaaaaaaaaaaaaaaaaaaaa', $order->payment_session_id);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.xendit.co/sessions'
            && $request['amount'] === 250000
            && $request['reference_id'] === $order->reference
            && $request['session_type'] === 'PAY'
            && $request['mode'] === 'PAYMENT_LINK'
            && $request['customer']['email'] === $customer->email
            && $request['customer']['reference_id'] === 'customer-'.$order->reference
            && $request['items'][0]['type'] === 'DIGITAL_PRODUCT'
            && $request['items'][0]['category'] === 'SOFTWARE'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('xnd_development_test:')));
    }

    public function test_checkout_charges_the_sale_price_while_the_promo_runs(): void
    {
        $this->fakeCreateSession();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 749000, 'sale_price' => 549000, 'sale_ends_at' => now()->addDay()]);

        $this->actingAs($customer)->post('/produk/'.$product->slug.'/beli', [], ['X-Inertia' => 'true'])->assertStatus(409);

        $this->assertSame(549000, Order::sole()->amount);
        Http::assertSent(fn (Request $request) => $request['amount'] === 549000);
    }

    public function test_checkout_charges_the_regular_price_after_the_promo_ends(): void
    {
        $this->fakeCreateSession();
        $customer = User::factory()->create();
        $product = Product::factory()->create(['price' => 749000, 'sale_price' => 549000, 'sale_ends_at' => now()->subMinute()]);

        $this->actingAs($customer)->post('/produk/'.$product->slug.'/beli', [], ['X-Inertia' => 'true'])->assertStatus(409);

        $this->assertSame(749000, Order::sole()->amount);
    }

    public function test_second_purchase_by_same_customer_sends_a_new_customer_reference(): void
    {
        $this->fakeCreateSession();
        $customer = User::factory()->create();
        [$first, $second] = Product::factory()->count(2)->create();

        $this->actingAs($customer)->post('/produk/'.$first->slug.'/beli');
        $this->actingAs($customer)->post('/produk/'.$second->slug.'/beli');

        $references = Http::recorded()->map(fn (array $pair) => $pair[0]['customer']['reference_id'])->all();
        $this->assertCount(2, $references);
        $this->assertNotSame($references[0], $references[1]);
    }

    public function test_repeated_checkout_reuses_the_pending_order(): void
    {
        $this->fakeCreateSession();
        $customer = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($customer)->post('/produk/'.$product->slug.'/beli');
        $this->actingAs($customer)->post('/produk/'.$product->slug.'/beli');

        $this->assertSame(1, Order::count());
        Http::assertSentCount(1);
    }

    public function test_gateway_failure_marks_order_failed_and_shows_message(): void
    {
        Http::fake(['api.xendit.co/sessions' => Http::response(['error_code' => 'API_VALIDATION_ERROR'], 400)]);
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())
            ->from('/produk/'.$product->slug)
            ->post('/produk/'.$product->slug.'/beli')
            ->assertRedirect('/produk/'.$product->slug)
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Failed, Order::sole()->status);
    }

    public function test_checkout_without_secret_key_fails_safely(): void
    {
        config(['services.xendit.secret_key' => null]);
        Http::fake();
        $product = Product::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post('/produk/'.$product->slug.'/beli')
            ->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_checkout_requires_verified_account_and_active_product(): void
    {
        $product = Product::factory()->create();

        $this->get('/produk/'.$product->slug.'/beli')->assertRedirect('/login');
        $this->post('/produk/'.$product->slug.'/beli')->assertRedirect('/login');

        $this->actingAs(User::factory()->unverified()->create())
            ->post('/produk/'.$product->slug.'/beli')
            ->assertRedirect('/email/verify');

        $draft = Product::factory()->draft()->create();
        $this->actingAs(User::factory()->create())->post('/produk/'.$draft->slug.'/beli')->assertNotFound();
        $this->assertSame(0, Order::count());
    }

    public function test_login_link_returns_buyer_to_the_product_page(): void
    {
        $product = Product::factory()->create();
        $customer = User::factory()->create();

        $this->get('/produk/'.$product->slug.'/beli')->assertRedirect('/login');
        $this->post('/login', ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect('/produk/'.$product->slug.'/beli');
        $this->get('/produk/'.$product->slug.'/beli')->assertRedirect('/produk/'.$product->slug);
    }

    public function test_order_page_is_private_and_syncs_status_from_xendit(): void
    {
        $order = Order::factory()->create();
        Http::fake(['api.xendit.co/sessions/*' => Http::response([
            'payment_session_id' => $order->payment_session_id,
            'reference_id' => $order->reference,
            'session_type' => 'PAY',
            'status' => 'COMPLETED',
            'amount' => $order->amount,
            'currency' => 'IDR',
            'payment_id' => 'py-123',
        ])]);

        $this->actingAs(User::factory()->create())->get('/akun/pesanan/'.$order->reference)->assertNotFound();

        $this->actingAs($order->user)
            ->get('/akun/pesanan/'.$order->reference)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Orders/Show')
                ->where('order.status', 'paid')
                ->where('order.paymentUrl', null));

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);

        $this->actingAs($order->user)->get('/akun')
            ->assertInertia(fn (Assert $page) => $page->has('orders', 1)->where('orders.0.reference', $order->reference));
    }

    public function test_only_admins_can_list_orders(): void
    {
        Order::factory()->count(2)->create();

        $this->actingAs(User::factory()->editor()->create())->get('/admin/orders')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/orders?status=pending')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Orders/Index')->has('orders.data', 2));
    }
}
