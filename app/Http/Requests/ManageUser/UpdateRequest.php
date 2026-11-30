<?php

namespace App\Http\Requests\ManageUser;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        return $actor?->canManageLaboranAccounts()
            && ($actor->canManageAllAccounts()
                || ($target instanceof User && $target->role === 'laboran' && $target->isNot($actor)));
    }

    public function rules(): array
    {
        return [
            'first_name' => 'nullable|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'username' => [
                'required',
                'string',
                'max:50',
                Rule::unique('akun', 'username')->ignore(
                    $this->route('user')->akun_id,
                    'akun_id',
                )->whereNull('deleted_at'),
            ],
            'password' => 'nullable|string|min:6',
            'is_active' => 'nullable|boolean',
        ];
    }
}
