<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Services\Payments\OrderPaymentService;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** Pembeli memperpanjang masa update lisensinya 1 tahun (RTD-069). */
class LicenseRenewalController extends Controller
{
    public function store(Request $request, License $license, OrderPaymentService $payments): Response
    {
        abort_unless($license->user_id === $request->user()->id, 404);

        try {
            $order = $payments->checkoutRenewal($request->user(), $license);
        } catch (PaymentGatewayException $e) {
            report($e);

            return back()->with('error', 'Pembayaran sedang tidak tersedia. Silakan coba lagi beberapa saat lagi.');
        }

        if ($order === null) {
            return back()->with('error', 'Masa update lisensi ini belum bisa diperpanjang.');
        }

        // Halaman bayar Xendit ada di domain lain, jadi perlu kunjungan penuh.
        return Inertia::location($order->payment_url);
    }
}
