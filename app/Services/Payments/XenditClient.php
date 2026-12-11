<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Client minimal untuk Xendit Payment Sessions API (mode PAYMENT_LINK / hosted checkout).
 *
 * @see https://docs.xendit.co/apidocs/create-session
 */
class XenditClient
{
    /**
     * @return array<string, mixed> Objek sesi dari Xendit (payment_session_id, payment_link_url, expires_at, ...).
     */
    public function createSession(Order $order, User $customer): array
    {
        $payload = [
            'reference_id' => $order->reference,
            'session_type' => 'PAY',
            'mode' => 'PAYMENT_LINK',
            'amount' => $order->amount,
            'currency' => $order->currency,
            'country' => 'ID',
            'locale' => 'id',
            'capture_method' => 'AUTOMATIC',
            'allow_save_payment_method' => 'DISABLED',
            'description' => Str::limit('Lisensi '.$order->product_name, 1000),
            'expires_at' => $order->expires_at?->toIso8601ZuluString(),
            'customer' => [
                // Unik per order: Xendit membuat customer baru dari objek ini dan menolak
                // reference_id yang sudah pernah dipakai (409 DUPLICATE_ERROR), jadi
                // `user-<id>` membuat checkout kedua pembeli yang sama selalu gagal (RTD-056).
                'reference_id' => 'customer-'.$order->reference,
                'type' => 'INDIVIDUAL',
                'email' => $customer->email,
                'individual_detail' => ['given_names' => Str::limit($customer->name, 50, '')],
            ],
            'items' => [[
                'reference_id' => 'product-'.$order->product_id,
                'type' => 'DIGITAL_PRODUCT',
                // Wajib di API (dokumentasi Xendit menyebutnya opsional, API menolak tanpa field ini).
                'category' => 'SOFTWARE',
                'name' => Str::limit($order->product_name, 255, ''),
                'net_unit_amount' => $order->amount,
                'quantity' => 1,
                'currency' => $order->currency,
            ]],
            'metadata' => ['order_reference' => $order->reference],
        ];

        // Xendit hanya menerima return URL HTTPS; di lokal (http) pembeli kembali manual.
        $returnUrl = route('account.orders.show', $order);
        if (str_starts_with($returnUrl, 'https://')) {
            $payload['success_return_url'] = $returnUrl;
            $payload['cancel_return_url'] = $returnUrl;
        }

        return $this->send(fn (PendingRequest $http) => $http->post('/sessions', $payload), 'create_session', $order->reference);
    }

    /**
     * Status sesi langsung dari Xendit. Dipakai untuk memverifikasi webhook dan halaman kembali.
     *
     * @return array<string, mixed>
     */
    public function getSession(string $paymentSessionId): array
    {
        if (! preg_match('/^ps-[A-Za-z0-9-]{1,61}$/', $paymentSessionId)) {
            throw new PaymentGatewayException('ID sesi pembayaran tidak valid.');
        }

        return $this->send(
            fn (PendingRequest $http) => $http->retry(2, 300, throw: false)->get('/sessions/'.$paymentSessionId),
            'get_session',
            $paymentSessionId,
        );
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array<string, mixed>
     */
    private function send(callable $call, string $operation, string $context): array
    {
        $secretKey = config('services.xendit.secret_key');
        if (! is_string($secretKey) || $secretKey === '') {
            throw new PaymentGatewayException('Pembayaran belum dikonfigurasi (XENDIT_SECRET_KEY kosong).');
        }

        try {
            $response = $call(Http::baseUrl(config('services.xendit.base_url'))
                ->withBasicAuth($secretKey, '')
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(15));
            $response->throw();
        } catch (ConnectionException|RequestException $e) {
            // Jangan log body request (berisi data pelanggan); cukup status, kode, dan pesan error Xendit.
            Log::warning('Xendit request failed', [
                'operation' => $operation,
                'context' => $context,
                'status' => $e instanceof RequestException ? $e->response->status() : null,
                'error_code' => $e instanceof RequestException ? $e->response->json('error_code') : null,
                // Pesan validasi Xendit menyebut nama field, bukan nilainya.
                'message' => $e instanceof RequestException ? Str::limit((string) $e->response->json('message'), 300) : null,
            ]);

            throw new PaymentGatewayException('Gagal menghubungi Xendit.', previous: $e);
        }

        $data = $response->json();
        if (! is_array($data) || ! is_string($data['payment_session_id'] ?? null)) {
            throw new PaymentGatewayException('Respons Xendit tidak valid.');
        }

        return $data;
    }
}
