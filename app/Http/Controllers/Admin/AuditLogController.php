<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar audit log (hanya baca). Pencatatan ada di {@see AuditLog::record()}. */
class AuditLogController extends Controller
{
    private const PER_PAGE = 30;

    private const SUBJECT_TYPES = ['article', 'category', 'product', 'order', 'user'];

    public function __invoke(Request $request): Response
    {
        Gate::authorize('view-audit-log');

        $filters = $request->validate([
            'type' => ['nullable', Rule::in(self::SUBJECT_TYPES)],
            'user' => ['nullable', 'integer'],
        ]);

        $logs = AuditLog::query()
            ->with('subject')
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('subject_type', $type))
            ->when($filters['user'] ?? null, fn ($query, int $userId) => $query->where('user_id', $userId))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'actor' => $log->actor_name,
                'subjectType' => $log->subject_type,
                'subjectLabel' => $log->subject_label,
                'subjectUrl' => $this->editUrl($log->subject),
                'changes' => collect($log->changes ?? [])
                    ->map(fn (array $change, string $field): array => [
                        'field' => $field,
                        'from' => $this->presentValue($change['from'] ?? null),
                        'to' => $this->presentValue($change['to'] ?? null),
                    ])
                    ->values(),
                'ipAddress' => $log->ip_address,
                'createdAt' => $log->created_at->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i'),
                'createdAtIso' => $log->created_at->toIso8601String(),
            ]);

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'filters' => ['type' => $filters['type'] ?? '', 'user' => (string) ($filters['user'] ?? '')],
            'staff' => User::query()->whereNotNull('role')->orderBy('name')->get(['id', 'name']),
            'seo' => Seo::make(title: 'Audit log | Admin', noindex: true),
        ]);
    }

    /** Link ke subjek yang masih ada; akun staf belum punya halaman admin. */
    private function editUrl(?Model $subject): ?string
    {
        return match ($subject?->getMorphClass()) {
            'article' => route('admin.articles.edit', $subject),
            'category' => route('admin.categories.edit', $subject),
            'product' => route('admin.products.edit', $subject),
            'order' => route('admin.orders.show', $subject),
            default => null,
        };
    }

    /** Timestamp di diff tersimpan UTC (format database); tampilkan di zona waktu admin. */
    private function presentValue(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value)) {
            return Carbon::parse($value, 'UTC')->timezone(config('app.display_timezone'))->translatedFormat('d M Y H:i');
        }

        return $value;
    }
}
