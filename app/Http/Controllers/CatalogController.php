<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Menu management. The store.user middleware limits every query to the merchant's store. */
class CatalogController extends Controller
{
    public function __invoke(): Response
    {
        $categories = Category::query()
            ->with(['products' => fn ($query) => $query->orderBy('id'), 'products.optionGroups.options'])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return Inertia::render('Catalog', [
            'option_groups' => OptionGroup::query()->with('options')->orderBy('position')->orderBy('id')->get()->map(fn (OptionGroup $group) => [
                'id' => $group->public_id,
                'name' => $group->name,
                'min_select' => $group->min_select,
                'max_select' => $group->max_select,
                'options' => $group->options->pluck('name'),
            ]),
            'categories' => $categories->map(fn (Category $category) => [
                'id' => $category->public_id,
                'name' => $category->name,
                'is_active' => $category->is_active,
                'products' => $category->products->map(fn (Product $product) => [
                    'id' => $product->public_id,
                    'category_id' => $category->public_id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => Money::format($product->price_cents),
                    'price_cents' => $product->price_cents,
                    'image_url' => $product->image_path ? Storage::disk('public')->url($product->image_path) : null,
                    'is_active' => $product->is_active,
                    'can_be_ordered' => $product->canBeOrdered(),
                    'option_groups' => $product->optionGroups->map(fn (OptionGroup $group) => [
                        'id' => $group->public_id,
                        'name' => $group->name,
                    ]),
                ]),
            ]),
        ]);
    }
}
