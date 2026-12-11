<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentWebhookEvent;
use App\Services\Payments\OrderPaymentService;
use App\Services\Payments\PaymentGatewayException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook Payment Sessions Xendit (`payment_session.completed` / `.expired`).
 *
 * 1. Header `x-callback-token` dicocokkan (timing-safe) dengan XENDIT_WEBHOOK_TOKEN.
 * 2. Isi webhook tidak dipercaya: status sesi diambil ulang dari API Xendit, lalu dicocokkan
 *    dengan order (reference, amount, currency) oleh OrderPaymentService.
 * 3. Webhook ganda/terlambat aman karena perubahan status idempotent.
 */
class XenditWebhookController extends Controller
{
    private const HANDLED_EVENTS = ['payment_session.completed', 'payment_session.expired'];

    public function __invoke(Request $request, OrderPaymentService $payments): JsonResponse
    {
        $expected = config('services.xendit.webhook_token');
        $given = $request->header('x-callback-token');

        if (! is_string($expected) || $expected === '' || ! is_string($given) || ! hash_equals($expected, $given)) {
            Log::warning('Rejected Xendit webhook with invalid callback token', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid callback token.'], 401);
        }

        $event = (string) $request->input('event', '');
        $sessionId = $request->input('data.payment_session_id');
        $sessionId = is_string($sessionId) ? substr($sessionId, 0, 64) : null;
        $order = $sessionId ? Order::firstWhere('payment_session_id', $sessionId) : null;

        $record = new PaymentWebhookEvent([
            'provider' => 'xendit',
            'event' => substr($event, 0, 60),
            'payment_session_id' => $sessionId,
            'order_id' => $order?->id,
            'payload' => $request->json()->all(),
        ]);

        if (! in_array($event, self::HANDLED_EVENTS, true) || $order === null) {
            $record->fill(['result' => OrderPaymentService::RESULT_IGNORED, 'note' => $order === null ? 'Order tidak dikenal' : 'Event tidak ditangani'])->save();

            return response()->json(['ok' => true]);
        }

        try {
            $result = $payments->syncFromProvider($order);
        } catch (PaymentGatewayException $e) {
            report($e);
            $record->fill(['result' => 'error', 'note' => 'Gagal verifikasi ke API Xendit'])->save();

            // 5xx agar Xendit mengirim ulang webhook nanti.
            return response()->json(['message' => 'Temporary failure.'], 503);
        }

        $record->fill(['result' => $result, 'note' => 'Status order: '.$order->refresh()->status->value])->save();

        return response()->json(['ok' => true]);
    }
}
