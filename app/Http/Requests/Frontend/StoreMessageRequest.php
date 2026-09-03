<?php

namespace App\Http\Requests\Frontend;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'select' => ['required', 'string', Rule::in(['Información general', 'Cotización', 'Soporte técnico', 'Otro'])],
            'message' => ['required', 'string', 'max:2000'],
            'politicas' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'El correo electrónico no es válido.',
            'phone.required' => 'El teléfono es obligatorio.',
            'select.required' => 'Selecciona un motivo de contacto.',
            'message.required' => 'El mensaje es obligatorio.',
            'politicas.accepted' => 'Debes aceptar la política de privacidad.',
        ];
    }
}
