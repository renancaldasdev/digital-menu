<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BusinessHoursRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'follows_hours' => ['required', 'boolean'],
            'shifts' => ['exclude_if:follows_hours,false', 'required', 'array', 'list', 'max:28'],
            'shifts.*.weekday' => ['required', 'integer', 'between:0,6'],
            'shifts.*.opens_at' => ['required', 'date_format:H:i'],
            'shifts.*.closes_at' => ['bail', 'required', 'date_format:H:i', function (string $attribute, string $closesAt, Closure $fail) {
                // Equal times mean 24 hours. Only midnight says that on purpose.
                if ($closesAt !== '00:00' && $closesAt === $this->input(str_replace('closes_at', 'opens_at', $attribute))) {
                    $fail('A loja abre e fecha no mesmo horário. Para 24 horas, use 00:00 nos dois.');
                }
            }],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'shifts.required' => 'Marque pelo menos um dia, ou escolha usar só o interruptor.',
            'shifts.*.*.required' => 'Informe o horário.',
            'shifts.*.*.date_format' => 'Informe um horário válido.',
        ];
    }
}
