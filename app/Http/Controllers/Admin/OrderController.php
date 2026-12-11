<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar order (baca saja) untuk admin. Status hanya berubah lewat verifikasi pembayaran. */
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
            ]);

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? ''],
            'statuses' => collect(OrderStatus::cases())->map(fn (OrderStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
            'seo' => Seo::make(title: 'Pesanan | Admin', noindex: true),
        ]);
    }
}
