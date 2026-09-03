<?php

namespace App\Http\Requests\Package;

use App\Models\Configuration\Sucursal;
use App\Models\Package\Encomienda;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendEncomiendasRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'sucursal_dest_id' => ['required', 'integer', Rule::exists(Sucursal::class, 'id')],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists(Encomienda::class, 'id')],
        ];
    }
}
