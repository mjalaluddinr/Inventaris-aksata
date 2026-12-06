<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveGeoLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // ASVS V8.2.1: Restrict changes to the area center to administrator accounts.
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        // ASVS V2.2.1: Validate coordinates at the server boundary before using them in access decisions.
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Lokasi perangkat belum berhasil dibaca.',
            'latitude.numeric' => 'Nilai lintang harus berupa angka.',
            'latitude.between' => 'Nilai lintang tidak valid.',
            'longitude.required' => 'Lokasi perangkat belum berhasil dibaca.',
            'longitude.numeric' => 'Nilai bujur harus berupa angka.',
            'longitude.between' => 'Nilai bujur tidak valid.',
        ];
    }
}
