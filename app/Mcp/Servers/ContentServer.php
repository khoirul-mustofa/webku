<?php

namespace App\Mcp\Servers;

use App\Mcp\Prompts\WriteArticlePrompt;
use App\Mcp\Resources\ContentStandardResource;
use App\Mcp\Tools\CreateArticleDraftTool;
use App\Mcp\Tools\GetArticleTool;
use App\Mcp\Tools\ListCategoriesTool;
use App\Mcp\Tools\ListProductsTool;
use App\Mcp\Tools\SearchArticlesTool;
use App\Mcp\Tools\UpdateArticleDraftTool;
use App\Mcp\Tools\UploadImageTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * Server MCP konten RakitIde (ADR 0008): AI membuat dan mengubah draf artikel atas nama staf
 * pemilik token. Tidak ada tool untuk menerbitkan, menghapus, atau data selain konten.
 */
#[Name('RakitIde Konten')]
#[Version('1.0.0')]
class ContentServer extends Server
{
    public const STANDARD_PATH = 'docs/15-CONTENT-STANDARD.md';

    protected array $tools = [
        ListCategoriesTool::class,
        SearchArticlesTool::class,
        GetArticleTool::class,
        ListProductsTool::class,
        UploadImageTool::class,
        CreateArticleDraftTool::class,
        UpdateArticleDraftTool::class,
    ];

    protected array $resources = [
        ContentStandardResource::class,
    ];

    protected array $prompts = [
        WriteArticlePrompt::class,
    ];

    /** Instruksi = alur kerja singkat + standar konten lengkap (satu sumber: docs/15). */
    protected function boot(): void
    {
        $this->instructions = <<<'MARKDOWN'
            Server ini untuk menulis DRAF artikel blog RakitIde (Bahasa Indonesia). Semua artikel
            masuk sebagai draf dan diterbitkan editor manusia setelah review; kamu tidak bisa
            menerbitkan atau menghapus.

            Alur kerja:
            1. search_articles untuk memastikan topik belum dibahas (bila sudah, usulkan pembaruan).
            2. list_categories untuk memilih category_id; list_products bila artikel menyebut produk.
            3. upload_image bila perlu gambar; pakai path untuk cover_image dan url di Markdown.
            4. create_article_draft. Bila ditolak, perbaiki sesuai pesan error lalu kirim ulang.
            5. update_article_draft untuk revisi draf yang kamu buat.

            Ikuti standar konten berikut. Aturan bertanda [cek otomatis] ditolak server bila dilanggar.

            MARKDOWN.self::standard();
    }

    public static function standard(): string
    {
        return (string) file_get_contents(base_path(self::STANDARD_PATH));
    }
}
