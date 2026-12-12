<?php

namespace Tests\Feature\Mcp;

use App\Support\ContentStandard;
use App\Support\ImageUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentStandardTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    public static function validArticle(array $overrides = []): array
    {
        $paragraph = str_repeat('Langkah ini menjelaskan cara memasang aplikasi sekolah dengan aman dan rapi. ', 12);

        return [
            'title' => 'Cara Backup Database Web School Secara Otomatis',
            'excerpt' => 'Panduan membuat backup database Web School harian di VPS supaya data sekolah aman bila server bermasalah.',
            'meta_description' => 'Pelajari cara membuat backup database Web School otomatis setiap hari di VPS Ubuntu, lengkap dengan perintah dan cara memulihkannya.',
            'category_id' => 1,
            'body' => "Artikel ini untuk operator sekolah.\n\n## Persiapan\n\n{$paragraph}\n\n### Cek akses\n\n{$paragraph}\n\n## Menjadwalkan backup\n\n{$paragraph}\n\n```bash\n# komentar bash bukan heading\nmysqldump db > backup.sql\n```\n\nLihat juga [panduan instalasi](/artikel/cara-install-web-school-di-vps).",
            ...$overrides,
        ];
    }

    public function test_valid_article_has_no_violations(): void
    {
        $this->assertSame([], ContentStandard::violations(self::validArticle()));
    }

    public function test_reports_measurable_rule_violations(): void
    {
        $violations = ContentStandard::violations([
            'title' => 'Pendek',
            'excerpt' => 'Terlalu pendek.',
            'meta_description' => 'Pendek juga.',
            'category_id' => null,
            'body' => "# Judul lagi\n\n#### Lompat\n\n<div>html</div>\n\n![](https://contoh.com/a.png)\n\nIsi singkat.",
        ]);

        $this->assertSame(['title', 'excerpt', 'meta_description', 'category_id', 'body'], array_keys($violations));
        $body = implode("\n", $violations['body']);
        $this->assertStringContainsString('minimal 300 kata', $body);
        $this->assertStringContainsString('H1', $body);
        $this->assertStringContainsString('melompat dari H1 ke H4', $body);
        $this->assertStringContainsString('HTML mentah', $body);
        $this->assertStringContainsString('teks alternatif', $body);
        $this->assertStringContainsString('hasil upload RakitIde', $body);
        $this->assertStringContainsString('tautan internal', $body);
    }

    public function test_heading_must_start_at_level_two(): void
    {
        $article = self::validArticle();
        $article['body'] = str_replace('## Persiapan', '### Persiapan', $article['body']);

        $this->assertStringContainsString('H1 ke H3', implode(' ', ContentStandard::violations($article)['body']));
    }

    public function test_accepts_images_uploaded_to_rakitide(): void
    {
        Storage::fake('public');
        $image = app(ImageUploader::class)->store(UploadedFile::fake()->image('a.png', 40, 40));
        $article = self::validArticle();
        $article['body'] .= "\n\n![Halaman cek server di installer]({$image['url']})";

        $this->assertSame([], ContentStandard::violations($article));
    }
}
