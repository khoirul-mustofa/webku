<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\ImageUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Upload gambar untuk isi konten dan sampul artikel. Mengembalikan JSON, bukan halaman Inertia. */
class ImageUploadController extends Controller
{
    public function __invoke(Request $request, ImageUploader $uploader): JsonResponse
    {
        $request->validate([
            // `image` menolak SVG (bisa memuat script); dimensi dibatasi agar GD tidak kehabisan memori.
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ]);

        try {
            $stored = $uploader->store($request->file('image'));
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['image' => 'File bukan gambar yang valid.']);
        }

        AuditLog::record('image.uploaded', changes: ['file' => ['from' => null, 'to' => $stored['path']]]);

        return response()->json($stored, 201);
    }
}
