<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Services\Licenses\LicenseActivationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Pembeli melepas domain lisensinya sendiri, misalnya saat sekolah pindah domain
 * (RTD-047, ADR 0006). Dibatasi sekali per 30 hari oleh LicenseActivationService.
 */
class LicenseActivationController extends Controller
{
    public function release(Request $request, License $license, LicenseActivation $activation, LicenseActivationService $activations): RedirectResponse
    {
        abort_unless($license->user_id === $request->user()->id && $activation->license_id === $license->id, 404);

        $activations->release($activation, $request->user());

        return back()->with('success', 'Domain '.$activation->reported_domain.' dilepas. Lisensi bisa diaktifkan di domain baru.');
    }
}
