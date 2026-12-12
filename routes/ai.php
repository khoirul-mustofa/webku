<?php

use App\Mcp\Servers\ContentServer;
use Laravel\Mcp\Facades\Mcp;

// Server MCP konten (ADR 0008): token Sanctum ber-ability `content:draft` milik staf.
Mcp::web('/mcp/konten', ContentServer::class)
    ->middleware(['auth:sanctum', 'mcp.content', 'throttle:mcp'])
    ->name('mcp.content');
