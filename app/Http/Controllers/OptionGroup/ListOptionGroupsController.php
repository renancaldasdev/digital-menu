<?php

declare(strict_types=1);

namespace App\Http\Controllers\OptionGroup;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

/** Sizes, extras... A group belongs to the store and can be used by many products. */
class ListOptionGroupsController extends Controller
{
    public function __invoke(): Response
    {
        $groups = OptionGroup::query()->with(['options', 'products'])->ordered()->get();
        $categories = Category::query()->has('products')->with('products')->ordered()->get();

        return Inertia::render('OptionGroups', [
            'groups' => $groups->map(fn (OptionGroup $group) => [
                'id' => $group->public_id,
                'name' => $group->name,
                'min_select' => $group->min_select,
                'max_select' => $group->max_select,
                'can_be_fulfilled' => $group->canBeFulfilled(),
                'options' => $group->options->map(fn (Option $option) => [
                    'id' => $option->public_id,
                    'name' => $option->name,
                    'price' => Money::format($option->price_cents),
                    'price_cents' => $option->price_cents,
                    'is_active' => $option->is_active,
                ]),
                'product_ids' => $group->products->map(fn (Product $product) => $product->public_id),
            ]),
            'categories' => $categories->map(fn (Category $category) => [
                'id' => $category->public_id,
                'name' => $category->name,
                'products' => $category->products->map(fn (Product $product) => [
                    'id' => $product->public_id,
                    'name' => $product->name,
                    'price_cents' => $product->price_cents,
                ]),
            ]),
        ]);
    }
}
