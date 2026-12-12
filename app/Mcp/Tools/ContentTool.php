<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;
use Laravel\Sanctum\PersonalAccessToken;

/** Dasar tool server konten: staf pemilik token dan nama klien untuk jejak draf. */
abstract class ContentTool extends Tool
{
    protected function author(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    /** Nama token Sanctum yang dipakai (mis. "Claude Desktop"); dicatat di `articles.source_client`. */
    protected function clientName(Request $request): string
    {
        $token = $request->user()?->currentAccessToken();

        return $token instanceof PersonalAccessToken ? (string) $token->name : 'MCP';
    }
}
