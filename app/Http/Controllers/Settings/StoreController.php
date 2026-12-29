<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\CurrentStore;
use App\Support\PhotoStorage;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class StoreController extends Controller
{
    private const FIELDS = [
        'name', 'description', 'whatsapp', 'zip_code', 'street', 'number', 'neighborhood', 'city', 'state',
    ];

    public function edit(CurrentStore $currentStore): Response
    {
        $store = $currentStore->get();

        return Inertia::render('settings/Store', [
            'details' => $store?->only(self::FIELDS),
            'appearance' => [
                'logo_url' => $store?->logo_path ? Storage::disk('public')->url($store->logo_path) : null,
                'cover_url' => $store?->cover_path ? Storage::disk('public')->url($store->cover_path) : null,
                'brand_color' => $store?->brand_color,
            ],
        ]);
    }

    public function update(Request $request, CurrentStore $currentStore): RedirectResponse
    {
        $request->merge([
            'whatsapp' => preg_replace('/\D+/', '', $request->string('whatsapp')->toString()),
            'state' => $request->string('state')->upper()->toString() ?: null,
        ]);

        $currentStore->get()?->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'whatsapp' => ['required', 'digits_between:10,11'],
            'zip_code' => ['nullable', 'regex:/^\d{5}-?\d{3}$/'],
            'street' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:20'],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'state' => ['nullable', 'regex:/^[A-Z]{2}$/'],
        ], [
            'zip_code.regex' => 'Informe o CEP com 8 números.',
            'state.regex' => 'Use a sigla do estado, por exemplo SP.',
        ]));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dados da loja atualizados.']);

        return back();
    }

    /** Logo, cover and brand color of the public menu. */
    public function updateAppearance(Request $request, CurrentStore $currentStore): RedirectResponse
    {
        $store = $currentStore->get();
        abort_if($store === null, 403);

        $request->validate([
            'logo' => PhotoStorage::rules(),
            'cover' => PhotoStorage::rules(),
            'remove_logo' => ['boolean'],
            'remove_cover' => ['boolean'],
            'brand_color' => ['bail', 'nullable', 'string', 'regex:/^#[0-9a-f]{6}$/i', $this->readableWithWhiteText(...)],
        ], [
            'logo.*' => PhotoStorage::MESSAGE,
            'cover.*' => PhotoStorage::MESSAGE,
            'brand_color.regex' => 'Escolha uma cor válida.',
        ]);

        $store->brand_color = $request->input('brand_color');
        $replaced = [];

        foreach (['logo' => 'logo_path', 'cover' => 'cover_path'] as $field => $column) {
            $old = $store->getAttribute($column);

            if ($request->hasFile($field)) {
                $store->setAttribute($column, PhotoStorage::store($request->file($field), $field, "stores/{$store->id}"));
            } elseif ($request->boolean("remove_{$field}")) {
                $store->setAttribute($column, null);
            }

            if ($old && $old !== $store->getAttribute($column)) {
                $replaced[] = $old;
            }
        }

        $store->save();
        // Only after saving, so a failure never leaves the menu without its images.
        Storage::disk('public')->delete($replaced);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aparência atualizada.']);

        return back();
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
