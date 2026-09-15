<?php

namespace App\Http\Requests\Facturacion;

use App\Models\Configuration\Sucursal;
use App\Models\Package\Customer;
use App\Models\Package\Encomienda;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'client_id' => [
                'required',
                'integer',
                Rule::exists(Customer::class, 'id'),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($this->input('tipoDoc') === '01' && Customer::query()->find($value)?->type_code !== '6') {
                        $fail('Una Factura requiere un cliente con RUC.');
                    }
                },
            ],
            'client_phone' => ['nullable', 'string', 'max:20'],
            'sucursal_id' => ['required', 'integer', Rule::exists(Sucursal::class, 'id')],
            'encomienda_id' => ['nullable', 'integer', Rule::exists(Encomienda::class, 'id')],
            'tipoDoc' => ['required', 'string', Rule::in(['01', '03'])],
            'tipoOperacion' => ['required', 'string', Rule::in(['0101', '1001'])],
            'formaPago_tipo' => ['required', 'string', Rule::in(['Contado', 'Credito'])],
            'fecha_vencimiento' => [
                Rule::requiredIf(fn (): bool => $this->input('formaPago_tipo') === 'Credito'),
                'nullable',
                'date',
                'after_or_equal:today',
            ],
            'tipoMoneda' => ['required', 'string', Rule::in(['PEN', 'USD'])],
            'observacion' => ['nullable', 'string', 'max:255'],
            'docAdjunto' => ['nullable', 'string', 'max:255'],
            'docAdjunto_type' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.descripcion' => ['required', 'string', 'max:255'],
            'lines.*.unidad' => ['required', 'string', 'max:10'],
            'lines.*.cantidad' => ['required', 'numeric', 'min:0.01'],
            'lines.*.mtoPrecioUnitario' => ['required', 'numeric', 'min:0.01'],
            'lines.*.codProducto' => ['nullable', 'string', 'max:50'],
            'document_flow' => ['nullable', 'boolean'],
        ];
    }
}
