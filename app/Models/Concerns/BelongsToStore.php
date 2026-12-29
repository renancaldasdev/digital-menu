<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Store;
use App\Support\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Multi-tenancy by column: filters every query by the current store and
 * fills store_id on create. Use on every table that has store_id.
 * To bypass on purpose (admin, jobs): Model::withoutGlobalScope('store').
 */
trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope('store', function (Builder $builder) {
            $current = app(CurrentStore::class);

            if ($current->has()) {
                $builder->where($builder->getModel()->getTable().'.store_id', $current->id());
            }
        });

        static::creating(function (Model $model) {
            $current = app(CurrentStore::class);

            if ($model->getAttribute('store_id') === null && $current->has()) {
                $model->setAttribute('store_id', $current->id());
            }
        });
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
