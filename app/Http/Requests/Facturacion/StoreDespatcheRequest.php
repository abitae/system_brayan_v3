<?php

namespace App\Http\Requests\Facturacion;

use App\Models\Configuration\Sucursal;
use App\Models\Package\Encomienda;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDespatcheRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'encomienda_id' => ['required', 'integer', Rule::exists(Encomienda::class, 'id')],
            'sucursal_id' => ['required', 'integer', Rule::exists(Sucursal::class, 'id')],
            'codTraslado' => ['required', 'string', 'max:2'],
            'modTraslado' => ['required', 'string', 'max:2'],
            'chofer_tipoDoc' => ['nullable', 'string', 'max:2'],
            'chofer_nroDoc' => ['nullable', 'string', 'max:20'],
            'chofer_licencia' => ['nullable', 'string', 'max:20'],
            'chofer_nombres' => ['nullable', 'string', 'max:255'],
            'chofer_apellidos' => ['nullable', 'string', 'max:255'],
            'vehiculo_placa' => ['nullable', 'string', 'max:10'],
            'pesoTotal' => ['nullable', 'string', 'max:20'],
            'undPesoTotal' => ['nullable', 'string', 'max:10'],
            'llegada_ubigueo' => ['nullable', 'string', 'max:10'],
            'llegada_direccion' => ['nullable', 'string', 'max:255'],
            'partida_ubigueo' => ['nullable', 'string', 'max:10'],
            'partida_direccion' => ['nullable', 'string', 'max:255'],
            'document_flow' => ['nullable', 'boolean'],
            'next_invoice' => ['nullable', 'string', Rule::in(['01', '03'])],
        ];
    }
}
