<?php

namespace App\Http\Requests\Configuration;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UpdateUserRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $user = $this->route('user');
        $userId = is_object($user) && property_exists($user, 'id') ? $user->id : $user;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')->ignore($userId)],
            'sucursal_id' => ['required', 'integer', 'exists:sucursals,id'],
            'role' => ['required', 'string', Rule::exists(Role::class, 'name')->whereNot('name', 'SuperAdmin')],
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }
}
