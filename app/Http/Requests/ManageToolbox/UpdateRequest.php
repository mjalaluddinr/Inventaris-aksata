<?php

namespace App\Http\Requests\ManageToolbox;

use App\Models\Toolbox;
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
        $namaToolboxRules = ['required', 'string', 'max:100'];
        $toolbox = $this->route('toolbox');
        if ($toolbox instanceof Toolbox && $this->input('nama_toolbox') !== $toolbox->nama_toolbox) {
            $namaToolboxRules[] = Rule::unique('toolbox', 'nama_toolbox')->ignore($toolbox);
        }

        // ASVS V2.2.2: Validate toolbox updates at the trusted request boundary.
        return [
            'nama_toolbox' => $namaToolboxRules,
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_toolbox.required' => 'Nama toolbox wajib diisi.',
            'nama_toolbox.unique' => 'Nama toolbox sudah digunakan.',
        ];
    }
}
