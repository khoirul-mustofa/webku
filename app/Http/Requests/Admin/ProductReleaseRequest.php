<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Unggah rilis produk (RTD-064). File besar bisa diunggah lewat `php artisan releases:add`. */
class ProductReleaseRequest extends FormRequest
{
    /** Batas ukuran ZIP dari form (KB). Batas `upload_max_filesize` PHP juga berlaku. */
    public const MAX_KILOBYTES = 200 * 1024;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('product'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.+-]+$/'],
            'released_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'file' => ['required', 'file', 'mimes:zip', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'version' => 'versi',
            'released_at' => 'tanggal rilis',
            'notes' => 'catatan rilis',
            'file' => 'file ZIP',
        ];
    }
}
