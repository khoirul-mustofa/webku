<?php

namespace App\Mcp\Tools\Concerns;

use App\Support\ContentStandard;
use Illuminate\Contracts\JsonSchema\JsonSchema;

/** Skema kolom artikel yang sama untuk create dan update draf. */
trait ArticleFieldsSchema
{
    /**
     * @return array<string, mixed>
     */
    protected function articleFields(JsonSchema $schema, bool $required): array
    {
        $field = fn ($type) => $required ? $type->required() : $type;

        return [
            'title' => $field($schema->string()->min(ContentStandard::TITLE_MIN)->max(ContentStandard::TITLE_MAX)
                ->description('Judul artikel, '.ContentStandard::TITLE_MIN.' sampai '.ContentStandard::TITLE_MAX.' karakter.')),
            'slug' => $schema->string()->max(220)->description('Opsional. Huruf kecil, angka, tanda hubung. Kosongkan agar dibuat dari judul.'),
            'category_id' => $field($schema->integer()->description('id dari list_categories.')),
            'excerpt' => $field($schema->string()->min(ContentStandard::EXCERPT_MIN)->max(ContentStandard::EXCERPT_MAX)
                ->description('Ringkasan satu atau dua kalimat.')),
            'body' => $field($schema->string()->description('Isi artikel dalam Markdown (GFM), minimal '.ContentStandard::MIN_WORDS.' kata, mulai dari heading ##, tanpa HTML.')),
            'meta_title' => $schema->string()->max(70)->description('Opsional, maksimal 70 karakter.'),
            'meta_description' => $field($schema->string()->min(ContentStandard::META_DESCRIPTION_MIN)->max(ContentStandard::META_DESCRIPTION_MAX)
                ->description('Deskripsi untuk hasil pencarian, unik per artikel.')),
            'cover_image' => $schema->string()->description('Opsional. Nilai path dari upload_image (uploads/...).'),
        ];
    }
}
