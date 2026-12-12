<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Payments\OrderPaymentService;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Checkout satu produk lewat halaman bayar Xendit (RTD-043). */
class CheckoutController extends Controller
{
    /**
     * Tamu yang menekan "Beli" diarahkan ke login lewat URL GET ini, lalu dikembalikan ke halaman produk.
     */
    public function start(string $slug): RedirectResponse
    {
        return to_route('products.show', $slug);
    }

    public function store(Request $request, string $slug, OrderPaymentService $payments): Response
    {
        $product = Product::active()->where('slug', $slug)->firstOrFail();

        if ($product->currentPrice() <= 0) {
            return back()->with('error', 'Produk ini belum bisa dibeli.');
        }

        try {
            $order = $payments->checkout($request->user(), $product);
        } catch (PaymentGatewayException $e) {
            report($e);

            return back()->with('error', 'Pembayaran sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.');
        }

        // Halaman bayar Xendit ada di domain lain, jadi perlu kunjungan penuh, bukan navigasi Inertia.
        return Inertia::location($order->payment_url);
    }
}
