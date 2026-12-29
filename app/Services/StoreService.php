<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Store;
use App\Support\PhotoStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StoreService
{
    /** @return string|null what is missing to open the store; null when the change was saved */
    public function setOpen(Store $store, bool $isOpen): ?string
    {
        $missing = $isOpen ? $store->missingToSell() : null;

        if ($missing === null) {
            $store->update(['is_open' => $isOpen]);
        }

        return $missing;
    }

    /** @param  array<string, mixed>  $data  validated by StoreAppearanceRequest */
    public function updateAppearance(Store $store, array $data): void
    {
        $store->brand_color = $data['brand_color'] ?? null;
        $replaced = [];

        foreach (['logo' => 'logo_path', 'cover' => 'cover_path'] as $field => $column) {
            $old = $store->getAttribute($column);

            if (isset($data[$field])) {
                $store->setAttribute($column, PhotoStorage::store($data[$field], $field, "stores/{$store->id}"));
            } elseif ($data["remove_{$field}"] ?? false) {
                $store->setAttribute($column, null);
            }

            if ($old && $old !== $store->getAttribute($column)) {
                $replaced[] = $old;
            }
        }

        $store->save();
        // Only after saving, so a failure never leaves the menu without its images.
        Storage::disk('public')->delete($replaced);
    }

    /** @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $shifts */
    public function replaceBusinessHours(Store $store, array $shifts): void
    {
        DB::transaction(function () use ($store, $shifts) {
            $store->businessHours()->delete();
            $store->businessHours()->createMany($shifts);
        });
    }
}
