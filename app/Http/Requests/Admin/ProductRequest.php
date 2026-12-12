<?php

namespace App\Http\Requests\Admin;

use App\Enums\LicenseEdition;
use App\Models\Product;
use App\Rules\UploadedImagePath;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', Product::class);
    }

    /**
     * Atribut produk siap disimpan (tanpa slug). Galeri dinormalisasi: urutan berindeks 0,
     * alt kosong menjadi null, galeri kosong menjadi null.
     *
     * @return array<string, mixed>
     */
    public function productAttributes(): array
    {
        $attributes = $this->safe()->except('slug');

        if (array_key_exists('gallery', $attributes)) {
            $gallery = array_values(array_map(fn (array $image): array => [
                'path' => $image['path'],
                'alt' => filled($image['alt'] ?? null) ? trim($image['alt']) : null,
            ], $attributes['gallery'] ?? []));

            $attributes['gallery'] = $gallery === [] ? null : $gallery;
        }

        // Edisi hanya bermakna untuk aplikasi yang memakai server lisensi.
        if (array_key_exists('app_code', $attributes) && blank($attributes['app_code'])) {
            $attributes['license_edition'] = null;
        }

        return $attributes;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($this->route('product'))],
            'tagline' => ['nullable', 'string', 'max:200'],
            'icon_image' => ['nullable', new UploadedImagePath],
            'gallery' => ['nullable', 'array', 'max:'.Product::GALLERY_LIMIT],
            'gallery.*' => ['array:path,alt'],
            'gallery.*.path' => ['required', 'distinct', new UploadedImagePath],
            'gallery.*.alt' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:100000'],
            // Rupiah utuh (integer), bukan float. Batas atas mencegah salah ketik nominal.
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'version' => ['nullable', 'string', 'max:30'],
            // Kosong berarti tanpa batas aktivasi (ADR 0004).
            'activation_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            // Server lisensi (ADR 0006): aplikasi yang sama (mis. web-school) dijual per edisi.
            'app_code' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'license_edition' => ['nullable', 'required_with:app_code', Rule::enum(LicenseEdition::class)],
            'meta_title' => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
            'status' => ['required', Rule::in([Product::STATUS_DRAFT, Product::STATUS_ACTIVE])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama produk',
            'slug' => 'slug',
            'tagline' => 'tagline',
            'icon_image' => 'ikon produk',
            'gallery' => 'galeri',
            'gallery.*.path' => 'gambar galeri',
            'gallery.*.alt' => 'teks alternatif',
            'description' => 'deskripsi',
            'price' => 'harga',
            'version' => 'versi',
            'activation_limit' => 'batas aktivasi',
            'app_code' => 'kode aplikasi',
            'license_edition' => 'edisi lisensi',
            'meta_title' => 'meta title',
            'meta_description' => 'meta description',
            'status' => 'status',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.',
            'gallery.max' => 'Galeri maksimal :max gambar.',
            'gallery.*.path.distinct' => 'Gambar yang sama tidak boleh dimasukkan dua kali.',
        ];
    }
}
