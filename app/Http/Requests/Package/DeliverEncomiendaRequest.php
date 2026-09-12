<?php

namespace App\Http\Requests\Package;

use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use App\Services\CajaService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'motivo_descuento' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn (): bool => (float) $this->input('monto_descuento', 0) > 0),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $montoDescuento = (float) $this->input('monto_descuento', 0);
            $encomienda = $this->route('encomienda');

            if ($montoDescuento <= 0 || ! $encomienda instanceof Encomienda) {
                return;
            }

            $tipoComprobante = $this->input('tipo_comprobante', $encomienda->tipo_comprobante);

            if ($tipoComprobante !== 'TICKET') {
                $validator->errors()->add('monto_descuento', 'El descuento solo está disponible para comprobantes Ticket.');
            }

            if ($montoDescuento >= (float) $encomienda->monto) {
                $validator->errors()->add('monto_descuento', 'El descuento debe ser menor al monto de la encomienda.');
            }
        }];
    }
}
