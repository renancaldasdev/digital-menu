<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\OptionGroup;
use App\Support\CurrentStore;
use App\Support\PhotoStorage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category_id' => [
                'required', 'string',
                Rule::exists('categories', 'public_id')->where('store_id', app(CurrentStore::class)->id()),
            ],
            'price_cents' => ['required', 'integer', 'between:0,9999999'],
            'photo' => PhotoStorage::rules(),
            'remove_photo' => ['boolean'],
            // Absent keeps the current groups. A form with files cannot send an empty list, so empty arrives as null.
            'option_group_ids' => ['nullable', 'array'],
            'option_group_ids.*' => ['string', Rule::in(OptionGroup::pluck('public_id'))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category_id.*' => 'Escolha uma categoria.',
            'price_cents.*' => 'Informe um preço válido, por exemplo 42,00.',
            'photo.*' => PhotoStorage::MESSAGE,
            'option_group_ids.*' => 'Um dos grupos não existe mais. Atualize a página e tente de novo.',
        ];
    }
}
