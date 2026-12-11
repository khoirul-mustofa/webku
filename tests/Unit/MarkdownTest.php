<?php

namespace Tests\Unit;

use App\Support\Markdown;
use PHPUnit\Framework\TestCase;

class MarkdownTest extends TestCase
{
    public function test_renders_syntax_produced_by_the_admin_editor(): void
    {
        $html = Markdown::toHtml(implode("\n", [
            '| Versi | PHP |',
            '| ----- | --- |',
            '| 12    | 8.2 |',
            '',
            '- [x] Pasang PHP',
            '- [ ] Pasang Composer',
            '',
            '~~lama~~',
            '',
            '```bash',
            'php artisan serve',
            '```',
        ]));

        $this->assertStringContainsString('<th>Versi</th>', $html);
        $this->assertStringContainsString('<td>8.2</td>', $html);
        $this->assertStringContainsString('<input checked="" disabled="" type="checkbox"> Pasang PHP', $html);
        $this->assertStringContainsString('<del>lama</del>', $html);
        $this->assertStringContainsString('<code class="language-bash">', $html);
    }

    public function test_escapes_raw_html_and_drops_unsafe_links(): void
    {
        $html = Markdown::toHtml("<script>alert(1)</script>\n\n[klik](javascript:alert(1)) ![x](javascript:alert(2))");

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }
}
