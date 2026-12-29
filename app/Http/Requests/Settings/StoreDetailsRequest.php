<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDetailsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'whatsapp' => preg_replace('/\D+/', '', $this->string('whatsapp')->toString()),
            'state' => $this->string('state')->upper()->toString() ?: null,
        ]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'whatsapp' => ['required', 'digits_between:10,11'],
            'zip_code' => ['nullable', 'regex:/^\d{5}-?\d{3}$/'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:20'],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'regex:/^[A-Z]{2}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'zip_code.regex' => 'Informe o CEP com 8 números.',
            'state.regex' => 'Use a sigla do estado, por exemplo SP.',
        ];
    }
}
