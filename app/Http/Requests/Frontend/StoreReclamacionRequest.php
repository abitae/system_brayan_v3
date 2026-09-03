<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReclamacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reclamo_nombre' => ['required', 'string', 'max:150'],
            'reclamo_documento' => ['required', 'string', 'max:20'],
            'reclamo_telefono' => ['required', 'string', 'max:20'],
            'reclamo_email' => ['required', 'email', 'max:150'],
            'reclamo_direccion' => ['required', 'string', 'max:255'],
            'reclamo_tipo' => ['required', 'string', Rule::in(['queja', 'reclamo'])],
            'reclamo_producto' => ['required', 'string', 'max:150'],
            'reclamo_monto' => ['required', 'numeric', 'min:0'],
            'reclamo_descripcion' => ['required', 'string', 'max:2000'],
            'reclamo_politicas' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reclamo_nombre.required' => 'El nombre es obligatorio.',
            'reclamo_documento.required' => 'El documento es obligatorio.',
            'reclamo_telefono.required' => 'El teléfono es obligatorio.',
            'reclamo_email.required' => 'El correo electrónico es obligatorio.',
            'reclamo_direccion.required' => 'La dirección es obligatoria.',
            'reclamo_tipo.required' => 'Selecciona si es una queja o un reclamo.',
            'reclamo_producto.required' => 'Indica el producto o servicio reclamado.',
            'reclamo_monto.required' => 'Indica el monto reclamado.',
            'reclamo_monto.numeric' => 'El monto reclamado debe ser un número.',
            'reclamo_descripcion.required' => 'La descripción es obligatoria.',
            'reclamo_politicas.accepted' => 'Debes aceptar la política de privacidad.',
        ];
    }
}
