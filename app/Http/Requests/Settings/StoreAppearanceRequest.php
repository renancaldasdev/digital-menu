<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Support\PhotoStorage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAppearanceRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'logo' => PhotoStorage::rules(),
            'cover' => PhotoStorage::rules(),
            'remove_logo' => ['boolean'],
            'remove_cover' => ['boolean'],
            'brand_color' => ['bail', 'nullable', 'string', 'regex:/^#[0-9a-f]{6}$/i', $this->readableWithWhiteText(...)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'logo.*' => PhotoStorage::MESSAGE,
            'cover.*' => PhotoStorage::MESSAGE,
            'brand_color.regex' => 'Escolha uma cor válida.',
        ];
    }

    /** Buttons have white text over the brand color: WCAG asks for a contrast of 4.5:1. */
    private function readableWithWhiteText(string $attribute, string $value, Closure $fail): void
    {
        [$red, $green, $blue] = array_map(function (string $hex): float {
            $channel = hexdec($hex) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($value, 1), 2));

        if (1.05 / (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue + 0.05) < 4.5) {
            $fail('Esta cor é clara demais para o texto branco dos botões. Escolha um tom mais escuro.');
        }
    }
}
