<?php

namespace App\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\Licenses\LicenseRenewer;
use App\Services\Licenses\LicenseUpgrader;
use App\Services\Payments\OrderPaymentService;
use App\Services\Payments\PaymentGatewayException;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Halaman pesanan, juga tujuan kembali dari Xendit. Redirect dari Xendit bukan bukti bayar:
     * order yang masih menunggu dicek ulang ke API Xendit (paling sering sekali per 10 detik).
     */
    public function show(Request $request, Order $order, OrderPaymentService $payments, LicenseUpgrader $upgrader, LicenseRenewer $renewer): Response
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $checkFailed = false;
        if ($order->status === OrderStatus::Pending && Cache::add('order-sync:'.$order->id, true, 10)) {
            try {
                $payments->syncFromProvider($order);
            } catch (PaymentGatewayException $e) {
                report($e);
                $checkFailed = true;
            }
        }

        // Order upgrade/perpanjangan menampilkan lisensi yang diubahnya (RTD-063, RTD-069).
        $relation = $order->type === OrderType::Purchase ? 'license' : 'targetLicense';
        $order->load([$relation.'.activeActivations', ...collect(AccountController::releaseRelations())->mapWithKeys(fn ($callback, $key) => [$relation.'.'.$key => $callback])->all()]);
        $license = $order->relatedLicense();

        return Inertia::render('Account/Orders/Show', [
            'order' => self::present($order),
            'license' => $license ? AccountController::presentLicense($license, $upgrader->quote($license), $renewer->quote($license)) : null,
            'checkFailed' => $checkFailed,
            'seo' => Seo::make(title: 'Pesanan '.$order->reference, noindex: true),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(Order $order): array
    {
        $timezone = config('app.display_timezone');

        return [
            'reference' => $order->reference,
            'productName' => $order->product_name,
            'type' => $order->type->value,
            'productVersion' => $order->product_version,
            'productUrl' => $order->product?->status === Product::STATUS_ACTIVE ? route('products.show', $order->product->slug) : null,
            'amount' => $order->formattedAmount(),
            'status' => $order->status->value,
            'statusLabel' => $order->status->label(),
            'createdAt' => $order->created_at->timezone($timezone)->translatedFormat('d M Y H:i'),
            'paidAt' => $order->paid_at?->timezone($timezone)->translatedFormat('d M Y H:i'),
            'refundedAt' => $order->refunded_at?->timezone($timezone)->translatedFormat('d M Y H:i'),
            'expiresAt' => $order->status === OrderStatus::Pending ? $order->expires_at?->timezone($timezone)->translatedFormat('d M Y H:i') : null,
            'paymentUrl' => $order->isPayable() ? $order->payment_url : null,
            'url' => route('account.orders.show', $order),
        ];
    }
}
