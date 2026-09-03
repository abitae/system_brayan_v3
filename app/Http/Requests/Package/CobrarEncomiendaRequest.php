<?php

namespace App\Http\Requests\Package;

use App\Models\Package\Customer;
use App\Services\CajaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CobrarEncomiendaRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'customer_fact_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'customer_fact_address' => ['nullable', 'string', 'max:255'],
            'customer_fact_phone' => ['nullable', 'string', 'max:20'],
            'tipo_comprobante' => ['required', 'string', Rule::in(['TICKET', 'BOLETA', 'FACTURA'])],
            'metodo_pago' => ['required', 'string', Rule::in(CajaService::METODOS_PAGO)],
            'monto_descuento' => ['nullable', 'numeric', 'min:0'],
            'motivo_descuento' => ['nullable', 'string', 'max:255'],
        ];
    }
}
