<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\HasPublicId;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use BelongsToStore, HasPosition, HasPublicId, SoftDeletes;

    protected $fillable = [
        'store_id', 'category_id', 'name', 'description', 'price_cents', 'image_path', 'position', 'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'price_cents' => 'integer'];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsToMany<OptionGroup, $this> in the order the merchant gave to the groups of the store */
    public function optionGroups(): BelongsToMany
    {
        return $this->belongsToMany(OptionGroup::class, 'option_group_product')
            ->orderBy('option_groups.position')
            ->orderBy('option_groups.id');
    }

    /** @return Attribute<string, never> */
    protected function priceFormatted(): Attribute
    {
        return Attribute::get(fn () => Money::format($this->price_cents));
    }

    /** @return Builder<static> */
    protected function siblings(): Builder
    {
        return static::query()->where('category_id', $this->category_id);
    }

    /** False when a required group cannot be fulfilled with the active options. */
    public function canBeOrdered(): bool
    {
        return $this->optionGroups->every(fn (OptionGroup $group) => $group->canBeFulfilled());
    }

    /**
     * Same rule as canBeOrdered(), answered by the database. Change both together.
     *
     * @param  Builder<$this>  $query
     */
    public function scopeOrderable(Builder $query): void
    {
        $query->whereDoesntHave('optionGroups', fn (Builder $group) => $group
            ->where(fn (Builder $group) => $group
                ->whereColumn('min_select', '>', 'max_select')
                ->orWhereHas('options', fn (Builder $option) => $option->active(), '<', DB::raw('option_groups.min_select'))));
    }

    /** @param Builder<$this> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
