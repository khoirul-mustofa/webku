<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server MCP konten (ADR 0008) hanya untuk token Sanctum ber-ability `content:draft`
 * milik staf yang masih aktif. Dipasang setelah `auth:sanctum`.
 */
class EnsureMcpContentToken
{
    public const ABILITY = 'content:draft';

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        $allowed = $token instanceof PersonalAccessToken
            && $token->can(self::ABILITY)
            && $user->isStaff()
            && ! $user->mustSetUpTwoFactor();

        if (! $allowed) {
            return response()->json(['message' => 'Token tidak berhak memakai server konten RakitIde.'], 403);
        }

        return $next($request);
    }
}
