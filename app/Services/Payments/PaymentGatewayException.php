<?php

namespace App\Services\Payments;

use RuntimeException;

/** Gagal berbicara dengan payment gateway (belum dikonfigurasi, timeout, atau respons tidak valid). */
class PaymentGatewayException extends RuntimeException {}
