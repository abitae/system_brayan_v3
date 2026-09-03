<?php

namespace App\Http\Requests\Package;

use App\Models\Package\Customer;
use App\Services\CajaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliverEncomiendaRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'documento' => ['required', 'string', 'max:20'],
            'pin' => ['required', 'digits:3'],

            'customer_fact_id' => ['nullable', 'integer', Rule::exists(Customer::class, 'id')],
            'customer_fact_address' => ['nullable', 'string', 'max:255'],
            'customer_fact_phone' => ['nullable', 'string', 'max:20'],
            'tipo_comprobante' => ['nullable', 'string', Rule::in(['TICKET', 'BOLETA', 'FACTURA'])],
            'metodo_pago' => ['nullable', 'string', Rule::in(CajaService::METODOS_PAGO)],
            'monto_descuento' => ['nullable', 'numeric', 'min:0'],
            'motivo_descuento' => ['nullable', 'string', 'max:255'],
        ];
    }
}
