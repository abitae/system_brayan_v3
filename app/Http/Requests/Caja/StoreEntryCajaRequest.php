<?php

namespace App\Http\Requests\Caja;

use App\Services\CajaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEntryCajaRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'monto_entry' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
            'metodo_pago' => ['required', 'string', Rule::in(CajaService::METODOS_PAGO)],
            'tipo_entry' => ['required', 'string', Rule::in(CajaService::TIPOS_INGRESO)],
        ];
    }
}
