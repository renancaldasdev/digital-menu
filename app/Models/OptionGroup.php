<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** "Size", "Extras", "Crust"... min_select 0 = optional; max_select 1 = single choice. */
class OptionGroup extends Model
{
    use BelongsToStore, HasPosition, HasPublicId;

    protected $fillable = ['store_id', 'name', 'min_select', 'max_select', 'position'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['min_select' => 'integer', 'max_select' => 'integer'];
    }

    /** @return HasMany<Option, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('position');
    }

    /** @return BelongsToMany<Product, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'option_group_product')->withPivot('position');
    }

    /** @return Builder<static> */
    protected function siblings(): Builder
    {
        return static::query()->where('store_id', $this->store_id);
    }

    /** False when the active options are fewer than the customer must choose: its products leave the menu. */
    public function canBeFulfilled(): bool
    {
        return $this->min_select <= min($this->max_select, $this->options->where('is_active', true)->count());
    }

    public function isRequired(): bool
    {
        return $this->min_select >= 1;
    }

    public function isSingleChoice(): bool
    {
        return $this->max_select === 1;
    }
}
