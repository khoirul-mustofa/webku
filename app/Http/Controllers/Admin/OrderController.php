<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RefundOrderRequest;
use App\Models\Order;
use App\Services\Payments\OrderPaymentService;
use App\Support\Seo;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use LogicException;

/**
 * Daftar dan detail order untuk admin. Status hanya berubah lewat OrderPaymentService:
 * verifikasi pembayaran, atau refund manual oleh admin (RTD-045).
 */
class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('view-orders');

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);
        $timezone = config('app.display_timezone');

        $orders = Order::query()
            ->with('user:id,name,email')
            ->when($filters['q'] ?? null, fn ($query, string $q) => $query->where(fn ($inner) => $inner
                ->where('reference', 'like', '%'.$q.'%')
                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', '%'.$q.'%'))))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'reference' => $order->reference,
                'customer' => $order->user->name,
                'email' => $order->user->email,
                'product' => $order->product_name,
                'amount' => $order->formattedAmount(),
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'createdAt' => $order->created_at->timezone($timezone)->translatedFormat('d M Y H:i'),
                'paidAt' => $order->paid_at?->timezone($timezone)->translatedFormat('d M Y H:i'),
                'url' => route('admin.orders.show', $order),
            ]);

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? ''],
            'statuses' => collect(OrderStatus::cases())->map(fn (OrderStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
            'seo' => Seo::make(title: 'Pesanan | Admin', noindex: true),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        Gate::authorize('view-orders');

        $order->load(['user:id,name,email', 'license', 'targetLicense']);
        $timezone = config('app.display_timezone');
        $format = fn (?CarbonInterface $date): ?string => $date?->timezone($timezone)->translatedFormat('d M Y H:i');
        $license = $order->relatedLicense();

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'reference' => $order->reference,
                'customer' => $order->user->name,
                'email' => $order->user->email,
                'productName' => $order->product_name,
                'typeLabel' => $order->type->label(),
                'isUpgrade' => $order->type === OrderType::Upgrade,
                // Upgrade lunas tanpa perubahan lisensi (mis. lisensi sudah Pro/dicabut) perlu refund manual.
                'upgradeNotApplied' => $order->type === OrderType::Upgrade && $order->status === OrderStatus::Paid && $order->license_changes === null,
                'productVersion' => $order->product_version,
                'amount' => $order->formattedAmount(),
                'status' => $order->status->value,
                'statusLabel' => $order->status->label(),
                'createdAt' => $format($order->created_at),
                'paidAt' => $format($order->paid_at),
                'paymentId' => $order->payment_id,
                'paymentSessionId' => $order->payment_session_id,
                'refundDeadline' => $format($order->refundDeadline()),
                'refundWindowPassed' => $order->refundDeadline()?->isPast() ?? false,
                'refundedAt' => $format($order->refunded_at),
                'refundReason' => $order->refund_reason,
            ],
            'license' => $license === null ? null : [
                'maskedKey' => $license->maskedKey(),
                'edition' => $license->edition?->label(),
                'status' => $license->status->value,
                'statusLabel' => $license->status->label(),
                'updatesUntil' => $license->updates_until->timezone($timezone)->translatedFormat('d M Y'),
                'revokedAt' => $format($license->revoked_at),
            ],
            'refundUrl' => $order->status === OrderStatus::Paid && $request->user()->can('refund-orders')
                ? route('admin.orders.refund', $order)
                : null,
            'refundWindowDays' => Order::REFUND_WINDOW_DAYS,
            'seo' => Seo::make(title: 'Pesanan '.$order->reference.' | Admin', noindex: true),
        ]);
    }

    public function refund(RefundOrderRequest $request, Order $order, OrderPaymentService $payments): RedirectResponse
    {
        try {
            $payments->refund($order, $request->validated('reason'), $request->user());
        } catch (LogicException) {
            return back()->withErrors(['reason' => 'Pesanan ini tidak berstatus lunas, jadi tidak bisa di-refund.']);
        }

        return to_route('admin.orders.show', $order)->with('success', 'Refund dicatat dan lisensi dicabut. Pembeli dikabari lewat email.');
    }
}
