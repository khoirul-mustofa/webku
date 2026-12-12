<?php

namespace App\Http\Resources;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Article */
class ArticleResource extends JsonResource
{
    /** Sertakan body HTML (hanya untuk halaman detail). */
    public bool $withBody = false;

    public function withBody(): static
    {
        $this->withBody = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'excerpt' => $this->excerpt,
            'coverUrl' => $this->coverUrl(),
            'coverThumbUrl' => $this->coverThumbUrl(),
            'url' => route('articles.show', $this->slug),
            'publishedAt' => $this->published_at->toDateString(),
            'publishedAtHuman' => $this->published_at->translatedFormat('d M Y'),
            'publishedAtLong' => $this->published_at->translatedFormat('d F Y'),
            'readingMinutes' => $this->readingMinutes(),
            'category' => $this->whenLoaded('category', fn () => $this->category ? (new CategoryResource($this->category))->resolve($request) : null),
            'author' => $this->whenLoaded('author', fn () => $this->author?->name),
            // HTML sudah disanitasi di server (Markdown, html_input=escape).
            'bodyHtml' => $this->when($this->withBody, fn () => $this->bodyHtml()),
        ];
    }
}
