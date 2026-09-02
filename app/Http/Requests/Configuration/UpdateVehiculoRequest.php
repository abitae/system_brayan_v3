<?php

namespace App\Http\Requests\Configuration;

use App\Models\Configuration\Vehiculo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehiculoRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $vehiculo = $this->route('vehiculo');
        $vehiculoId = is_object($vehiculo) && property_exists($vehiculo, 'id') ? $vehiculo->id : $vehiculo;

        return [
            'placa' => ['required', 'string', 'max:10', Rule::unique(Vehiculo::class, 'placa')->ignore($vehiculoId)],
            'marca' => ['required', 'string', 'max:100'],
            'modelo' => ['required', 'string', 'max:100'],
            'tipo' => ['required', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:50'],
            'largo' => ['nullable', 'string', 'max:20'],
            'ancho' => ['nullable', 'string', 'max:20'],
            'alto' => ['nullable', 'string', 'max:20'],
            'pesoBruto' => ['nullable', 'string', 'max:20'],
            'pesoNeto' => ['nullable', 'string', 'max:20'],
            'mtc' => ['nullable', 'string', 'max:100'],
            'nroCirculacion' => ['required', 'string', 'max:100'],
            'codEmisor' => ['nullable', 'string', 'max:100'],
            'nroAutorizacion' => ['required', 'string', 'max:100'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:4096'],
        ];
    }
}
