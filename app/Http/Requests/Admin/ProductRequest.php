<?php

namespace App\Http\Requests\Admin;

use App\Models\Product;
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($this->route('product'))],
            'tagline' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:100000'],
            // Rupiah utuh (integer), bukan float. Batas atas mencegah salah ketik nominal.
            'price' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'version' => ['nullable', 'string', 'max:30'],
            // Kosong berarti tanpa batas aktivasi (ADR 0004).
            'activation_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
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
            'description' => 'deskripsi',
            'price' => 'harga',
            'version' => 'versi',
            'activation_limit' => 'batas aktivasi',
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
        return ['slug.regex' => 'Slug hanya boleh berisi huruf kecil, angka, dan tanda hubung.'];
    }
}
