<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class DeliverySettingsRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'accepts_delivery' => ['required', 'boolean'],
            'accepts_pickup' => ['required', 'boolean'],
            'min_order_cents' => ['required', 'integer', 'between:0,9999999'],
            'delivery_time_minutes' => ['nullable', 'integer', 'between:1,600'],
            'pickup_time_minutes' => ['nullable', 'integer', 'between:1,600'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'min_order_cents.*' => 'Informe um valor válido, por exemplo 30,00.',
            '*_minutes.*' => 'Informe o tempo em minutos, de 1 a 600.',
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && ! $this->boolean('accepts_delivery') && ! $this->boolean('accepts_pickup')) {
                $validator->errors()->add('accepts_delivery', 'Ative a entrega ou a retirada.');
            }
        }];
    }
}
