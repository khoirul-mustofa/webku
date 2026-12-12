<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

#[Name('tulis_artikel')]
#[Description('Mulai menulis draf artikel RakitIde sesuai standar konten.')]
class WriteArticlePrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'topik' => ['required', 'string', 'max:200'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'pembaca' => ['nullable', 'string', 'max:200'],
        ]);

        $lines = [
            'Tulis draf artikel RakitIde tentang: '.$data['topik'].'.',
            isset($data['kategori']) ? 'Kategori yang diinginkan: '.$data['kategori'].'.' : null,
            isset($data['pembaca']) ? 'Target pembaca: '.$data['pembaca'].'.' : null,
            'Ikuti standar konten di instruksi server (resource rakitide://standar-konten).',
            'Langkah: search_articles untuk cek topik ganda, list_categories untuk category_id, list_products bila menyebut produk, lalu create_article_draft.',
            'Jangan mengarang fakta, angka, atau testimoni. Bila ragu tentang suatu langkah, tulis apa yang perlu dicek editor di ringkasan jawabanmu, bukan di artikel.',
        ];

        return Response::text(implode("\n", array_filter($lines)));
    }

    /**
     * @return array<int, Argument>
     */
    public function arguments(): array
    {
        return [
            new Argument('topik', 'Topik atau judul kerja artikel.', required: true),
            new Argument('kategori', 'Nama kategori yang diinginkan (opsional).'),
            new Argument('pembaca', 'Target pembaca, mis. operator sekolah pemula (opsional).'),
        ];
    }
}
