<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman akun pelanggan (RTD-042). Aksi ubah profil dan password ditangani route
 * Fortify; controller ini hanya merender halaman.
 */
class AccountController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $orders = $request->user()->orders()->with('product:id,slug,status')->latest('id')->limit(20)->get();

        return Inertia::render('Account/Dashboard', [
            'orders' => $orders->map(fn (Order $order) => OrderController::present($order)),
            'seo' => Seo::make(title: 'Akun saya', noindex: true),
        ]);
    }

    public function profile(Request $request): Response
    {
        return Inertia::render('Account/Profile', [
            'profile' => [
                'name' => $request->user()->name,
                'email' => $request->user()->email,
            ],
            'status' => $request->session()->get('status'),
            'seo' => Seo::make(title: 'Profil & password', noindex: true),
        ]);
    }
}
