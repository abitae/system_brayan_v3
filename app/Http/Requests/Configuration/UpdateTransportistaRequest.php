<?php

namespace App\Http\Requests\Configuration;

use App\Models\Configuration\Transportista;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransportistaRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $transportista = $this->route('transportista');
        $transportistaId = is_object($transportista) && property_exists($transportista, 'id') ? $transportista->id : $transportista;

        return [
            'type_code' => ['required', 'string', 'max:2'],
            'dni' => ['required', 'string', 'max:15', Rule::unique(Transportista::class, 'dni')->ignore($transportistaId)],
            'licencia' => ['required', 'string', 'max:20', Rule::unique(Transportista::class, 'licencia')->ignore($transportistaId)],
            'name' => ['required', 'string', 'max:255'],
            'tipo' => ['required', 'string', 'max:50'],
        ];
    }
}
