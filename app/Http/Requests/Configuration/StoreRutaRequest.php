<?php

namespace App\Http\Requests\Configuration;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRutaRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'sucursal_id' => ['nullable', 'integer', 'exists:sucursals,id'],
            'sucursal_destino_id' => ['required', 'integer', 'exists:sucursals,id'],
            'vehiculo_id' => ['required', 'integer', 'exists:vehiculos,id'],
            'transportista_id' => ['required', 'integer', 'exists:transportistas,id'],
        ];
    }
}
