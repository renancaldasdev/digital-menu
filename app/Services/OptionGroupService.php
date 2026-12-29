<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OptionGroup;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OptionGroupService
{
    /**
     * Creates or updates the whole group: rule, options in order and the products that use it.
     *
     * @param  array<string, mixed>  $data  validated by OptionGroupRequest
     */
    public function save(OptionGroup $group, array $data): void
    {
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

    /** False when products still use the group. Without this, a pizza would silently start to sell with no size, for the base price. */
    public function delete(OptionGroup $group): bool
    {
        if ($group->products()->exists()) {
            return false;
        }

        $group->delete();

        return true;
    }
}
