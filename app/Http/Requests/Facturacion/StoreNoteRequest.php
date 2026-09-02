<?php

namespace App\Http\Requests\Facturacion;

use App\Models\Configuration\Sucursal;
use App\Models\Facturacion\Invoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNoteRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'integer', Rule::exists(Invoice::class, 'id')],
            'sucursal_id' => ['required', 'integer', Rule::exists(Sucursal::class, 'id')],
            'codMotivo' => ['required', 'string', Rule::exists('sunat_09', 'codigo')],
            'lines' => ['nullable', 'array'],
            'lines.*.descripcion' => ['required_with:lines', 'string', 'max:255'],
            'lines.*.unidad' => ['required_with:lines', 'string', 'max:10'],
            'lines.*.cantidad' => ['required_with:lines', 'numeric', 'min:0.01'],
            'lines.*.mtoPrecioUnitario' => ['required_with:lines', 'numeric', 'min:0.01'],
            'lines.*.codProducto' => ['nullable', 'string', 'max:50'],
        ];
    }
}
