<?php

namespace App\Http\Requests\ManageLemari;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ruangan_id' => ['required', 'string', 'exists:ruangan,ruangan_id'],
            // ASVS 2.2.1/2.2.2: Reject duplicate cabinet names across all rooms and records.
            'nama_lemari' => ['required', 'string', 'max:100', Rule::unique('lemari', 'nama_lemari')],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'ruangan_id.required' => 'Ruangan wajib dipilih.',
            'ruangan_id.exists' => 'Ruangan tidak ditemukan.',
            'nama_lemari.required' => 'Nama lemari wajib diisi.',
            'nama_lemari.unique' => 'Nama lemari sudah digunakan.',
        ];
    }
}
