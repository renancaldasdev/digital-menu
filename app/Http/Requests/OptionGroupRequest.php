<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The whole group at once: rule, options in order and the products that use it. */
class OptionGroupRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $group = $this->route('optionGroup');
        $options = $this->input('options');

        return [
            'name' => ['required', 'string', 'max:255'],
            'min_select' => ['required', 'integer', 'min:0', 'lte:max_select'],
            'max_select' => ['required', 'integer', 'min:1', 'max:'.(is_array($options) ? max(1, count($options)) : 1)],
            'options' => ['required', 'array', 'list', 'max:50'],
            // Only the options of this group: a new group has none yet.
            'options.*.id' => [
                'nullable', 'string', 'distinct',
                Rule::in($group instanceof OptionGroup ? $group->options->map(fn (Option $option) => $option->public_id) : []),
            ],
            'options.*.name' => ['required', 'string', 'max:255', 'distinct:ignore_case'],
            'options.*.price_cents' => ['required', 'integer', 'between:0,9999999'],
            'product_ids' => ['present', 'array'],
            'product_ids.*' => ['string', Rule::in(Product::pluck('public_id'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'options.required' => 'Adicione pelo menos uma opção.',
            'options.max' => 'Use até 50 opções.',
            'options.*.id.*' => 'Esta opção mudou. Atualize a página e tente de novo.',
            'options.*.name.distinct' => 'Já existe uma opção com este nome.',
            'options.*.price_cents.*' => 'Informe um valor válido, por exemplo 12,00.',
            'max_select.*' => 'O máximo precisa ser de 1 até a quantidade de opções.',
            'min_select.*' => 'O mínimo não pode passar do máximo.',
            'product_ids.*' => 'Um dos produtos não existe mais. Atualize a página e tente de novo.',
        ];
    }
}
