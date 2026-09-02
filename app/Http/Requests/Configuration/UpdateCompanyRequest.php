<?php

namespace App\Http\Requests\Configuration;

use App\Models\Configuration\Company;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $company = Company::query()->first();
        $isCreating = $company === null;

        return [
            'ruc' => ['required', 'digits:11', Rule::unique(Company::class, 'ruc')->ignore($company?->id)],
            'razonSocial' => ['required', 'string', 'max:255'],
            'nombreComercial' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:20'],
            'ubigeo' => ['nullable', 'string', 'max:10'],
            'ctaBanco' => ['nullable', 'string', 'max:50'],
            'pin' => ['nullable', 'string', 'max:10'],
            'nroMtc' => ['nullable', 'string', 'max:50'],
            'sol_user' => ['required', 'string', 'max:100'],
            'sol_pass' => [$isCreating ? 'required' : 'nullable', 'string', 'max:100'],
            'client_id' => ['nullable', 'string', 'max:100'],
            'client_secret' => ['nullable', 'string', 'max:100'],
            'production' => ['boolean'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'certificate' => [$isCreating ? 'required' : 'nullable', 'file', 'mimes:pfx,pem', 'max:4096'],
        ];
    }
}
