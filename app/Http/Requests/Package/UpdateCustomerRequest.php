<?php

namespace App\Http\Requests\Package;

use App\Models\Package\Customer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        $customer = $this->route('customer');
        $customerId = is_object($customer) && property_exists($customer, 'id') ? $customer->id : $customer;

        return [
            'type_code' => ['required', 'string', 'max:2'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique(Customer::class, 'code')
                    ->where(fn ($query) => $query->where('type_code', $this->input('type_code')))
                    ->ignore($customerId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'ubigeo' => ['nullable', 'string', 'max:20'],
        ];
    }
}
