<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureMcpContentToken;
use App\Models\AuditLog;
use App\Support\Seo;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Token AI (ADR 0008): staf membuat token bearer untuk server MCP konten. Token hanya
 * ber-ability `content:draft`, berlaku maks 90 hari, dan teksnya hanya ditampilkan sekali.
 */
class AiTokenController extends Controller
{
    public const MAX_ACTIVE_TOKENS = 5;

    /** Pilihan masa berlaku (hari). */
    public const LIFETIMES = [30, 60, 90];

    public function index(Request $request): Response
    {
        $tokens = $request->user()->tokens()
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest()
            ->get()
            ->map(fn (PersonalAccessToken $token): array => [
                'id' => $token->id,
                'name' => $token->name,
                'createdAt' => $this->format($token->created_at),
                'lastUsedAt' => $this->format($token->last_used_at),
                'expiresAt' => $this->format($token->expires_at),
                'destroyUrl' => route('admin.account.ai-tokens.destroy', $token->id),
            ]);

        return Inertia::render('Admin/Account/AiTokens', [
            'tokens' => $tokens,
            'newToken' => $request->session()->get('newToken'),
            'endpoint' => route('mcp.content'),
            'lifetimes' => self::LIFETIMES,
            'maxTokens' => self::MAX_ACTIVE_TOKENS,
            'storeUrl' => route('admin.account.ai-tokens.store'),
            'seo' => Seo::make(title: 'Token AI (MCP) | Admin', noindex: true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'days' => ['required', 'integer', Rule::in(self::LIFETIMES)],
        ], [], ['name' => 'nama token', 'days' => 'masa berlaku']);

        $active = $user->tokens()->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->count();

        if ($active >= self::MAX_ACTIVE_TOKENS) {
            return back()->withErrors(['name' => sprintf('Maksimal %d token aktif. Cabut token yang tidak dipakai dulu.', self::MAX_ACTIVE_TOKENS)]);
        }

        $token = DB::transaction(function () use ($user, $data) {
            $token = $user->createToken($data['name'], [EnsureMcpContentToken::ABILITY], now()->addDays((int) $data['days']));
            AuditLog::record('user.ai_token_created', $user, ['token' => ['from' => null, 'to' => $data['name']]]);

            return $token;
        });

        return to_route('admin.account.ai-tokens.index')
            ->with('newToken', $token->plainTextToken)
            ->with('success', 'Token dibuat. Salin sekarang; token tidak akan ditampilkan lagi.');
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $user = $request->user();
        $model = $user->tokens()->whereKey($token)->firstOrFail();

        DB::transaction(function () use ($user, $model): void {
            AuditLog::record('user.ai_token_revoked', $user, ['token' => ['from' => $model->name, 'to' => null]]);
            $model->delete();
        });

        return back()->with('success', 'Token dicabut. AI yang memakainya tidak bisa terhubung lagi.');
    }

    private function format(?DateTimeInterface $date): ?string
    {
        return $date ? Carbon::instance($date)->timezone(config('app.display_timezone'))->translatedFormat('j M Y H:i') : null;
    }
}
