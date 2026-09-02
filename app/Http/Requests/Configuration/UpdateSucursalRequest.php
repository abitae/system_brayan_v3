<?php

namespace App\Http\Requests\Configuration;

use App\Models\Configuration\Sucursal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSucursalRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $sucursal = $this->route('sucursal');
        $sucursalId = is_object($sucursal) && property_exists($sucursal, 'id') ? $sucursal->id : $sucursal;

        return [
            'code' => ['required', 'string', 'max:3', Rule::unique(Sucursal::class, 'code')->ignore($sucursalId)],
            'codeSunat' => ['required', 'string', 'max:4'],
            'igv' => ['required', 'numeric', 'min:0', 'max:100'],
            'serieFactura' => ['required', 'string', 'max:10'],
            'serieBoleta' => ['required', 'string', 'max:10'],
            'serieGuiaRemision' => ['required', 'string', 'max:10'],
            'serieNotaCreditoFactura' => ['required', 'string', 'max:10'],
            'serieNotaCreditoBoleta' => ['required', 'string', 'max:10'],
            'serieNotaDebitoFactura' => ['required', 'string', 'max:10'],
            'serieNotaDebitoBoleta' => ['required', 'string', 'max:10'],
            'color' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:255'],
            'departamento' => ['required', 'string', 'max:100'],
            'provincia' => ['required', 'string', 'max:100'],
            'distrito' => ['required', 'string', 'max:100'],
            'urbanizacion' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'ubigeo' => ['required', 'string', 'max:10'],
        ];
    }
}
