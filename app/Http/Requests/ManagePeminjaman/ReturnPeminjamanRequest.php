<?php

namespace App\Http\Requests\ManagePeminjaman;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnPeminjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->canProcessLoans();
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            // ASVS 2.2.1/2.2.2: validate each returned quantity and condition at the trusted request boundary.
            'returns' => ['required', 'array', 'min:1'],
            'returns.*' => ['required', 'array', 'min:1', 'max:25'],
            'returns.*.*' => ['required', 'array:quantity,condition'],
            'returns.*.*.quantity' => ['required', 'integer', 'min:1'],
            'returns.*.*.condition' => ['required', 'string', Rule::in(['baik', 'rusak_ringan', 'rusak_berat', 'hilang'])],
            'note' => ['nullable', 'string', 'max:255'],
            'tab' => ['nullable', Rule::in(['pending', 'borrowed', 'history'])],
        ];
    }
}
