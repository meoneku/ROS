<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStaffUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('users.manage') ?? false;
    }

    public function rules(): array
    {
        $staff = $this->route('staffUser');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($staff instanceof User ? $staff->id : null)],
            'password' => [$staff instanceof User ? 'nullable' : 'required', 'string', 'min:6', 'max:100'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'is_active' => ['nullable', 'boolean'],
            'permission_overrides' => ['nullable', 'array'],
            'permission_overrides.*' => ['in:inherit,grant,revoke'],
        ];
    }
}
