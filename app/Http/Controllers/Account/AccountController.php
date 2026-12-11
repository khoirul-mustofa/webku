<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\License;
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
        $licenses = $request->user()->licenses()->with('order:id,reference')->latest('id')->limit(50)->get();

        return Inertia::render('Account/Dashboard', [
            'licenses' => $licenses->map(fn (License $license) => self::presentLicense($license)),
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

    /**
     * Data lisensi untuk pemiliknya. Kunci lisensi yang dicabut tidak ditampilkan lagi.
     *
     * @return array<string, mixed>
     */
    public static function presentLicense(License $license): array
    {
        $timezone = config('app.display_timezone');

        return [
            'id' => $license->id,
            'key' => $license->isActive() ? $license->key : null,
            'productName' => $license->product_name,
            'productVersion' => $license->product_version,
            'activationLimit' => $license->activation_limit,
            'updatesUntil' => $license->updates_until->timezone($timezone)->translatedFormat('d M Y'),
            'hasUpdates' => $license->hasUpdateEntitlement(),
            'status' => $license->status->value,
            'statusLabel' => $license->status->label(),
            'orderUrl' => $license->relationLoaded('order') ? route('account.orders.show', $license->order) : null,
        ];
    }
}
