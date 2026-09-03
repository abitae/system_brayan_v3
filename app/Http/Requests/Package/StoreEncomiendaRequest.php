<?php

namespace App\Http\Requests\Package;

use App\Models\Configuration\Sucursal;
use App\Models\Package\Customer;
use App\Services\CajaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEncomiendaRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|Closure|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'remitente_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'remitente_address' => ['nullable', 'string', 'max:255'],
            'remitente_phone' => ['nullable', 'string', 'max:20'],

            'destinatario_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'destinatario_address' => ['nullable', 'string', 'max:255'],
            'destinatario_phone' => ['nullable', 'string', 'max:20'],

            'isHome' => ['boolean'],
            'isPickupHome' => ['boolean'],
            'isReturn' => ['boolean'],

            'sucursal_dest_id' => [
                'required',
                'integer',
                Rule::exists(Sucursal::class, 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ((int) $value === (int) $this->user()?->sucursal_id) {
                        $fail('La sucursal destino debe ser diferente a la sucursal origen.');
                    }
                },
            ],

            'paquetes' => ['required', 'array', 'min:1'],
            'paquetes.*.cantidad' => ['required', 'numeric', 'min:0.01'],
            'paquetes.*.und_medida' => ['required', 'string', 'max:10'],
            'paquetes.*.description' => ['required', 'string', 'max:255'],
            'paquetes.*.peso' => ['required', 'numeric', 'min:0'],
            'paquetes.*.amount' => ['required', 'numeric', 'min:0.01'],

            'customer_fact_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'customer_fact_address' => ['nullable', 'string', 'max:255'],
            'customer_fact_phone' => ['nullable', 'string', 'max:20'],

            'estado_pago' => ['required', 'string', Rule::in(['PAGADO', 'CONTRA ENTREGA'])],
            'tipo_comprobante' => ['required', 'string', Rule::in(['TICKET', 'BOLETA', 'FACTURA'])],
            'metodo_pago' => ['required', 'string', Rule::in(CajaService::METODOS_PAGO)],

            'glosa' => ['nullable', 'string', 'max:1000'],
            'observation' => ['nullable', 'string', 'max:1000'],

            'docsTraslado' => ['nullable', 'array'],
            'docsTraslado.*.tipoDoc' => ['required', 'string', 'max:50'],
            'docsTraslado.*.documento' => ['required', 'string', 'max:50'],
            'docsTraslado.*.ruc' => ['required', 'string', 'max:11'],

            'partida_direccion' => ['nullable', 'string', 'max:255'],
            'partida_ubigeo' => ['nullable', 'string', 'max:20'],
            'llegada_direccion' => ['nullable', 'string', 'max:255'],
            'llegada_ubigeo' => ['nullable', 'string', 'max:20'],

            'pin1' => ['required', 'digits:3'],
            'pin2' => ['required', 'digits:3', 'same:pin1'],
        ];
    }
}
