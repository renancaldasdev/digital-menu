<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\CurrentStore;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliveryZoneRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('delivery_zones')->where('store_id', app(CurrentStore::class)->id())->ignore($this->route('zone')),
            ],
            'fee_cents' => ['required', 'integer', 'between:0,9999999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.unique' => 'Este bairro já está cadastrado.',
            'fee_cents.*' => 'Informe uma taxa válida, por exemplo 5,00.',
        ];
    }
}
