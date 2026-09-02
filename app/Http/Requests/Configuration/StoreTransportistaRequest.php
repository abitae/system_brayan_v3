<?php

namespace App\Http\Requests\Configuration;

use App\Models\Configuration\Transportista;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransportistaRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'type_code' => ['required', 'string', 'max:2'],
            'dni' => ['required', 'string', 'max:15', Rule::unique(Transportista::class, 'dni')],
            'licencia' => ['required', 'string', 'max:20', Rule::unique(Transportista::class, 'licencia')],
            'name' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'string', 'max:50'],
        ];
    }
}
