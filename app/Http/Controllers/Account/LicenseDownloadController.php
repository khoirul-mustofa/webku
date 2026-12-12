<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\ProductRelease;
use App\Services\Releases\ProductReleaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Pemegang lisensi aktif mengunduh rilis yang masuk masa update-nya (RTD-064).
 * File berisi watermark sidik jari lisensi.
 */
class LicenseDownloadController extends Controller
{
    public function download(Request $request, License $license, ProductRelease $release, ProductReleaseService $releases): BinaryFileResponse
    {
        abort_unless($license->user_id === $request->user()->id, 404);
        abort_unless($license->isActive() && $release->isCoveredBy($license), 403, 'Rilis ini tidak termasuk lisensi atau masa update Anda.');

        $path = $releases->watermarkedCopy($release, $license);
        $releases->recordDownload($release, $license, $request->ip(), $request->userAgent());

        $name = Str::slug($license->product_name).'-'.$release->version.'.zip';

        return response()->download($path, $name, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
