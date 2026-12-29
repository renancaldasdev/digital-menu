<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Support\PhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function store(ProductRequest $request): RedirectResponse
    {
        $this->save($request, new Product);

        return back();
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->save($request, $product);

        return back();
    }

    /** Paused products leave the menu but stay in the panel. */
    public function availability(Request $request, Product $product): RedirectResponse
    {
        $product->update($request->validate(['is_active' => ['required', 'boolean']]));

        return back();
    }

    public function move(Request $request, Product $product): RedirectResponse
    {
        $product->move($request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return back();
    }

    private function save(ProductRequest $request, Product $product): void
    {
        $oldPhoto = $product->image_path;

        $product->fill($request->safe()->only(['name', 'description', 'price_cents']));
        $product->category_id = Category::where('public_id', $request->validated('category_id'))->firstOrFail()->id;

        if ($product->exists && $product->isDirty('category_id')) {
            $product->sendToEnd();
        }

        if ($request->hasFile('photo')) {
            $product->image_path = PhotoStorage::store($request->file('photo'), 'photo', "products/{$request->user()->store->id}");
        } elseif ($request->boolean('remove_photo')) {
            $product->image_path = null;
        }

        // Together, so a required choice is never missing from a product already on sale.
        DB::transaction(function () use ($request, $product) {
            $product->save();

            if ($request->has('option_group_ids')) {
                $product->optionGroups()->sync(
                    OptionGroup::whereIn('public_id', $request->validated('option_group_ids') ?? [])->pluck('id'),
                );
            }
        });

        // Only after saving, so a failure never leaves the product without its photo.
        if ($oldPhoto && $oldPhoto !== $product->image_path) {
            Storage::disk('public')->delete($oldPhoto);
        }
    }
}
