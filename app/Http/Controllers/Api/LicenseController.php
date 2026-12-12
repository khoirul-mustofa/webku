<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActivateLicenseRequest;
use App\Services\Licenses\LicenseActivationException;
use App\Services\Licenses\LicenseActivationService;
use App\Services\Licenses\LicenseTokenSigner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * API lisensi untuk aplikasi yang dipasang pembeli (RTD-047, ADR 0006). Kontrak respons
 * mengikuti klien Web School: sukses `{token, message}`, gagal `{message}`.
 */
class LicenseController extends Controller
{
    public function activate(ActivateLicenseRequest $request, LicenseActivationService $activations): JsonResponse
    {
        try {
            $result = $activations->activate(
                licenseKey: $request->validated('license_key'),
                reportedDomain: $request->validated('domain'),
                appUrl: $request->validated('app_url'),
                appCode: $request->validated('app_code'),
                appVersion: $request->validated('app_version'),
                ip: $request->ip(),
            );
        } catch (LicenseActivationException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json($result);
    }

    public function publicKey(LicenseTokenSigner $signer): Response
    {
        return response($signer->publicKeyPem(), 200, [
            'Content-Type' => 'application/x-pem-file',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
