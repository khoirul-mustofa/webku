<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Permintaan aktivasi dari aplikasi pembeli (RTD-047, ADR 0006). */
class ActivateLicenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'license_key' => ['required', 'string', 'max:40'],
            'domain' => ['required', 'string', 'max:255'],
            'app_url' => ['nullable', 'string', 'max:255'],
            'app_code' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'app_version' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'license_key' => 'kunci lisensi',
            'domain' => 'domain',
            'app_url' => 'URL aplikasi',
            'app_code' => 'kode aplikasi',
            'app_version' => 'versi aplikasi',
        ];
    }
}
