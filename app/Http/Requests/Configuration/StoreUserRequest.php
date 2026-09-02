<?php

namespace App\Http\Requests\Configuration;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class StoreUserRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'sucursal_id' => ['required', 'integer', 'exists:sucursals,id'],
            'role' => ['required', 'string', Rule::exists(Role::class, 'name')->whereNot('name', 'SuperAdmin')],
        ];
    }
}
