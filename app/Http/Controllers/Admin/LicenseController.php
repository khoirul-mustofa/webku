<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LicenseStatus;
use App\Http\Controllers\Controller;
use App\Models\License;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Daftar lisensi (baca saja) untuk admin. Kunci ditampilkan tersamar; pencarian kunci
 * harus persis agar admin bisa menelusuri kunci yang dikirim pembeli.
 */
class LicenseController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('view-licenses');

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(LicenseStatus::class)],
        ]);
        $timezone = config('app.display_timezone');

        $licenses = License::query()
            ->with(['user:id,name,email', 'order:id,reference'])
            ->when($filters['q'] ?? null, fn ($query, string $q) => $query->where(fn ($inner) => $inner
                ->where('key', Str::upper(trim($q)))
                ->orWhereHas('order', fn ($order) => $order->where('reference', 'like', '%'.$q.'%'))
                ->orWhereHas('user', fn ($user) => $user->where('email', 'like', '%'.$q.'%'))))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (License $license): array => [
                'id' => $license->id,
                'maskedKey' => '*****-*****-*****-*****-'.Str::afterLast($license->key, '-'),
                'product' => $license->product_name,
                'productVersion' => $license->product_version,
                'customer' => $license->user->name,
                'email' => $license->user->email,
                'orderReference' => $license->order->reference,
                'activationLimit' => $license->activation_limit,
                'updatesUntil' => $license->updates_until->timezone($timezone)->translatedFormat('d M Y'),
                'hasUpdates' => $license->hasUpdateEntitlement(),
                'status' => $license->status->value,
                'statusLabel' => $license->status->label(),
                'issuedAt' => $license->created_at->timezone($timezone)->translatedFormat('d M Y H:i'),
            ]);

        return Inertia::render('Admin/Licenses/Index', [
            'licenses' => $licenses,
            'filters' => ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? ''],
            'statuses' => collect(LicenseStatus::cases())->map(fn (LicenseStatus $s) => ['value' => $s->value, 'label' => $s->label()]),
            'seo' => Seo::make(title: 'Lisensi | Admin', noindex: true),
        ]);
    }
}
