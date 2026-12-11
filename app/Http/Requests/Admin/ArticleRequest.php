<?php

namespace App\Http\Requests\Admin;

use App\Models\Article;
use App\Support\ImageUploader;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $article = $this->route('article');

        return $article instanceof Article
            ? $this->user()->can('update', $article)
            : $this->user()->can('create', Article::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('articles', 'slug')->ignore($this->route('article'))],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            // Hanya path hasil upload yang benar-benar ada; mencegah form menunjuk file sembarang.
            'cover_image' => [
                'bail', 'nullable', 'string', 'max:255', 'regex:'.ImageUploader::PATH_PATTERN,
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! Storage::disk('public')->exists($value)) {
                        $fail('Gambar sampul tidak ditemukan. Unggah ulang gambarnya.');
                    }
                },
            ],
            'body' => ['required', 'string', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'status' => ['required', Rule::in([Article::STATUS_DRAFT, Article::STATUS_PUBLISHED])],
            'published_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => 'judul',
            'slug' => 'slug',
            'category_id' => 'kategori',
            'excerpt' => 'ringkasan',
            'body' => 'isi artikel',
            'meta_title' => 'meta title',
            'meta_description' => 'meta description',
            'status' => 'status',
            'published_at' => 'waktu terbit',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.'];
    }

    /**
     * Waktu terbit dalam UTC. Input dibaca dalam zona waktu tampilan (default WIB).
     * Artikel yang diterbitkan tanpa waktu terbit memakai waktu sekarang.
     */
    public function publishedAt(?Carbon $current = null): ?Carbon
    {
        $input = $this->validated('published_at');

        if ($input) {
            $parsed = Carbon::parse($input, config('app.display_timezone'))->utc();

            // Input form tanpa detik: menit yang sama berarti tidak diubah, jangan potong detiknya.
            return $current?->copy()->startOfMinute()->equalTo($parsed) ? $current : $parsed;
        }

        if ($this->validated('status') === Article::STATUS_PUBLISHED) {
            return $current ?? now();
        }

        return null;
    }
}
