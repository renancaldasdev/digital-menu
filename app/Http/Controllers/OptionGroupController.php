<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\OptionGroupRequest;
use App\Models\Category;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Sizes, extras... A group belongs to the store and can be used by many products. */
class OptionGroupController extends Controller
{
    public function index(): Response
    {
        $groups = OptionGroup::query()->with(['options', 'products'])->orderBy('position')->orderBy('id')->get();
        $categories = Category::query()->has('products')->with('products')->orderBy('position')->orderBy('id')->get();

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

    public function store(OptionGroupRequest $request): RedirectResponse
    {
        $this->save($request, new OptionGroup);

        return back();
    }

    public function update(OptionGroupRequest $request, OptionGroup $optionGroup): RedirectResponse
    {
        $this->save($request, $optionGroup);

        return back();
    }

    public function move(Request $request, OptionGroup $optionGroup): RedirectResponse
    {
        $optionGroup->move($request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    /** Paused options leave the menu but stay in the panel. */
    public function availability(Request $request, Option $option): RedirectResponse
    {
        $option->update($request->validate(['is_active' => ['required', 'boolean']]));

        return back();
    }

    public function destroy(OptionGroup $optionGroup): RedirectResponse
    {
        // Without this, a pizza would silently start to sell with no size, for the base price.
        if ($optionGroup->products()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Desmarque os produtos que usam este grupo antes de excluir.']);

            return back();
        }

        $optionGroup->delete();

        return back();
    }

    private function save(OptionGroupRequest $request, OptionGroup $group): void
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $group) {
            $group->fill(['name' => $data['name'], 'min_select' => $data['min_select'], 'max_select' => $data['max_select']])->save();

            // Options keep their ids, because the carts saved in the browsers point to them.
            $group->options()->whereNotIn('public_id', array_filter(array_column($data['options'], 'id')))->delete();

            foreach ($data['options'] as $index => $option) {
                $values = ['name' => $option['name'], 'price_cents' => $option['price_cents'], 'position' => $index + 1];

                if (isset($option['id'])) {
                    $group->options()->where('public_id', $option['id'])->update($values);
                } else {
                    $group->options()->create($values);
                }
            }

            $group->products()->sync(Product::whereIn('public_id', $data['product_ids'])->pluck('id'));
        });
    }
}
