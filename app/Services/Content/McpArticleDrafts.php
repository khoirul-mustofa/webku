<?php

namespace App\Services\Content;

use App\Http\Requests\Admin\ArticleRequest;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\User;
use App\Rules\UploadedImagePath;
use App\Support\ContentStandard;
use App\Support\UniqueSlug;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya jalur AI (server MCP, ADR 0008) menulis artikel: selalu draf, selalu atas nama
 * staf pemilik token, selalu lolos standar konten `docs/15`, dan tercatat di audit log.
 */
class McpArticleDrafts
{
    /** Kolom yang boleh diisi AI. Status dan waktu terbit sengaja tidak ada. */
    public const FIELDS = ['title', 'slug', 'category_id', 'excerpt', 'cover_image', 'body', 'meta_title', 'meta_description'];

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(User $author, string $client, array $input): Article
    {
        $data = $this->validate(array_intersect_key($input, array_flip(self::FIELDS)));

        $article = new Article(collect($data)->except('slug')->all());
        $article->slug = $data['slug'] ?? UniqueSlug::make(Article::class, $data['title'], maxLength: 200);
        $article->author_id = $author->id;
        $article->status = Article::STATUS_DRAFT;
        $article->published_at = null;
        $article->source = Article::SOURCE_MCP;
        $article->source_client = $client;

        DB::transaction(function () use ($article, $author): void {
            $article->save();
            AuditLog::record('article.mcp_created', $article, ['source_client' => ['from' => null, 'to' => $article->source_client]], $author);
        });

        return $article;
    }

    /**
     * Ubah draf. Kolom yang tidak dikirim tetap; hasil gabungan divalidasi ulang utuh.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $author, string $client, Article $article, array $input): Article
    {
        if (! $this->canEdit($author, $article)) {
            throw ValidationException::withMessages([
                'article_id' => 'Hanya draf yang dibuat lewat MCP oleh akun ini yang boleh diubah. Artikel yang sudah terbit diubah editor di panel admin.',
            ]);
        }

        $current = collect(self::FIELDS)->mapWithKeys(fn (string $field): array => [$field => $article->getAttribute($field)])->all();
        $data = $this->validate([...$current, ...array_intersect_key($input, array_flip(self::FIELDS))], $article);

        $article->fill(collect($data)->except('slug')->all());
        $article->slug = $data['slug'] ?? UniqueSlug::make(Article::class, $data['title'], $article->id, 200);
        $article->source_client = $client;

        DB::transaction(function () use ($article, $author): void {
            $article->save();
            $changes = AuditLog::diff($article);

            if ($changes !== []) {
                AuditLog::record('article.mcp_updated', $article, $changes, $author);
            }
        });

        return $article;
    }

    /** Draf MCP milik staf ini yang belum pernah terbit. */
    public function canEdit(User $author, Article $article): bool
    {
        return $article->source === Article::SOURCE_MCP
            && $article->author_id === $author->id
            && $article->status === Article::STATUS_DRAFT
            && $article->published_at === null;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validate(array $input, ?Article $article = null): array
    {
        $request = new ArticleRequest;
        $validator = Validator::make($input, [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('articles', 'slug')->ignore($article)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'excerpt' => ['required', 'string', 'max:500'],
            'cover_image' => ['nullable', new UploadedImagePath],
            'body' => ['required', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['required', 'string', 'max:160'],
        ], $request->messages(), $request->attributes());

        $validator->after(function ($validator) use ($input): void {
            foreach (ContentStandard::violations($input) as $field => $messages) {
                foreach ($messages as $message) {
                    $validator->errors()->add($field, $message);
                }
            }
        });

        $data = $validator->validate();
        $data['slug'] = blank($data['slug'] ?? null) ? null : $data['slug'];

        return $data;
    }
}
