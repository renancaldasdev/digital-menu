<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\Store;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Storage;

/** What the public pages of a store share: which products are on sale and how they reach the page. */
abstract class StorefrontController extends Controller
{
    protected function currentStore(Request $request): Store
    {
        return $request->attributes->get('store');
    }

    /** @return array{name: string, brand_color: string|null, is_open: bool, is_demo: bool, min_order_cents: int} */
    protected function storeProps(Store $store): array
    {
        return [
            'name' => $store->name,
            'brand_color' => $store->brand_color,
            'is_open' => $store->isOpenNow(),
            'is_demo' => $store->isDemo(),
            'min_order_cents' => (int) $store->min_order_cents,
        ];
    }

    /** @return Collection<int, Category> active categories that have something to sell */
    protected function catalog(Store $store): Collection
    {
        return $store->categories()
            ->active()
            ->with([
                'products' => fn ($query) => $query->active(),
                'products.optionGroups.options' => fn ($query) => $query->active(),
            ])
            ->get()
            ->each(fn (Category $category) => $category->setRelation(
                'products',
                $category->products->filter($this->canBeOrdered(...))->values(),
            ))
            ->filter(fn (Category $category) => $category->products->isNotEmpty())
            ->values();
    }

    /** @return SupportCollection<int, array<string, mixed>> */
    protected function catalogProducts(Store $store): SupportCollection
    {
        return $this->catalog($store)
            ->toBase()
            ->flatMap(fn (Category $category) => $category->products->map($this->productProps(...)))
            ->values();
    }

    /** @return HasMany<Product, Store> check canBeOrdered() on the results */
    protected function productsOnSale(Store $store): HasMany
    {
        return $store->products()
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->with(['optionGroups.options' => fn ($query) => $query->active()]);
    }

    /** False when a required group cannot be fulfilled with the active options. */
    protected function canBeOrdered(Product $product): bool
    {
        return $product->optionGroups->every(
            fn (OptionGroup $group) => $group->min_select <= min($group->max_select, $group->options->count()),
        );
    }

    /** @return array<string, mixed> */
    protected function productProps(Product $product): array
    {
        return [
            'id' => $product->public_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $this->priceLabel($product),
            'price_cents' => $product->price_cents,
            'image_url' => $this->imageUrl($product->image_path),
            'option_groups' => $product->optionGroups
                ->filter(fn (OptionGroup $group) => $group->options->isNotEmpty())
                ->values()
                ->map(fn (OptionGroup $group) => [
                    'id' => $group->public_id,
                    'name' => $group->name,
                    'min_select' => $group->min_select,
                    'max_select' => $group->max_select,
                    'options' => $group->options->map(fn (Option $option) => [
                        'id' => $option->public_id,
                        'name' => $option->name,
                        'price_cents' => $option->price_cents,
                    ]),
                ]),
        ];
    }

    protected function imageUrl(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** Cheapest valid price, with "a partir de" when some option changes it. */
    protected function priceLabel(Product $product): string
    {
        $required = $product->optionGroups->sum(
            fn (OptionGroup $group) => $group->options->sortBy('price_cents')->take($group->min_select)->sum('price_cents'),
        );
        $price = Money::format($product->price_cents + (int) $required);
        $varies = $product->optionGroups->contains(
            fn (OptionGroup $group) => $group->options->contains('price_cents', '>', 0),
        );

        return $varies ? "a partir de {$price}" : $price;
    }
}
