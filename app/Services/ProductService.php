<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Support\PhotoStorage;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductService
{
    /**
     * Creates or updates.
     *
     * @param  array<string, mixed>  $data  validated by ProductRequest
     */
    public function save(Product $product, array $data): void
    {
        $oldPhoto = $product->image_path;
        $category = Category::where('public_id', $data['category_id'])->firstOrFail();

        $product->fill(Arr::only($data, ['name', 'description', 'price_cents']));
        $product->category_id = $category->id;

        if ($product->exists && $product->isDirty('category_id')) {
            $product->sendToEnd();
        }

        if (isset($data['photo'])) {
            $product->image_path = PhotoStorage::store($data['photo'], 'photo', "products/{$category->store_id}");
        } elseif ($data['remove_photo'] ?? false) {
            $product->image_path = null;
        }

        // Together, so a required choice is never missing from a product already on sale.
        DB::transaction(function () use ($data, $product) {
            $product->save();

            if (array_key_exists('option_group_ids', $data)) {
                $product->optionGroups()->sync(
                    OptionGroup::whereIn('public_id', $data['option_group_ids'] ?? [])->pluck('id'),
                );
            }
        });

        // Only after saving, so a failure never leaves the product without its photo.
        if ($oldPhoto && $oldPhoto !== $product->image_path) {
            Storage::disk('public')->delete($oldPhoto);
        }
    }
}
