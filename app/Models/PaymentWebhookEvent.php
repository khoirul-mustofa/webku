<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Webhook pembayaran yang lolos verifikasi token. Append-only. */
class PaymentWebhookEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['provider', 'event', 'payment_session_id', 'order_id', 'payload', 'result', 'note'];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
