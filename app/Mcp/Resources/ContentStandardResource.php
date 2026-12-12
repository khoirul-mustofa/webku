<?php

namespace App\Mcp\Resources;

use App\Mcp\Servers\ContentServer;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

#[Name('standar-konten')]
#[Uri('rakitide://standar-konten')]
#[MimeType('text/markdown')]
#[Description('Standar konten artikel RakitIde: prinsip, struktur, gaya bahasa, dan aturan yang dicek otomatis.')]
class ContentStandardResource extends Resource
{
    public function handle(Request $request): Response
    {
        return Response::text(ContentServer::standard());
    }
}
