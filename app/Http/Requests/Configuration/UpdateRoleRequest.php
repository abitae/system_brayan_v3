<?php

namespace App\Http\Requests\Configuration;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UpdateRoleRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $roleId = is_object($role) && property_exists($role, 'id') ? $role->id : $role;

        return [
            'name' => ['required', 'string', 'min:4', 'max:100', 'not_in:SuperAdmin', Rule::unique(Role::class, 'name')->ignore($roleId)],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::exists(Permission::class, 'name')],
        ];
    }
}
