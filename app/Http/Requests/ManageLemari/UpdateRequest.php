<?php

namespace App\Http\Requests\ManageLemari;

use App\Models\Lemari;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $namaLemariRules = ['required', 'string', 'max:100'];
        $lemari = $this->route('lemari');
        if ($lemari instanceof Lemari && $this->input('nama_lemari') !== $lemari->nama_lemari) {
            $namaLemariRules[] = Rule::unique('lemari', 'nama_lemari')->ignore($lemari);
        }

        return [
            'ruangan_id' => ['required', 'string', 'exists:ruangan,ruangan_id'],
            // ASVS 2.2.1/2.2.2: Reject duplicate cabinet names while allowing the current record.
            'nama_lemari' => $namaLemariRules,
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
