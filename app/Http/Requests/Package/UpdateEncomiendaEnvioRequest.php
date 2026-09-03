<?php

namespace App\Http\Requests\Package;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEncomiendaEnvioRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'destinatario_address' => ['nullable', 'string', 'max:255'],
            'destinatario_phone' => ['nullable', 'string', 'max:20'],
            'isHome' => ['boolean'],

            'paquetes' => ['required', 'array', 'min:1'],
            'paquetes.*.cantidad' => ['required', 'numeric', 'min:0.01'],
            'paquetes.*.und_medida' => ['required', 'string', 'max:10'],
            'paquetes.*.description' => ['required', 'string', 'max:255'],
            'paquetes.*.peso' => ['required', 'numeric', 'min:0'],
            'paquetes.*.amount' => ['required', 'numeric', 'min:0.01'],
        ];
    }
}
