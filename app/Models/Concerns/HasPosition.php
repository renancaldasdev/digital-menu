<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Order chosen by the merchant. New records go to the end. Declare it after BelongsToStore, which fills store_id. */
trait HasPosition
{
    /** @return Builder<static> the records ordered together with this one */
    abstract protected function siblings(): Builder;

    public static function bootHasPosition(): void
    {
        static::creating(function (self $model) {
            if ($model->getAttribute('position') === null) {
                $model->sendToEnd();
            }
        });
    }

    /** @param Builder<$this> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /** Only sets the attribute: save the model afterwards. */
    public function sendToEnd(): void
    {
        $this->setAttribute('position', (int) $this->siblings()->max('position') + 1);
    }

    /** Swaps places with the neighbor. Does nothing at the ends of the list. */
    public function move(string $direction): void
    {
        DB::transaction(function () use ($direction) {
            $ordered = $this->siblings()->ordered()->lockForUpdate()->get()->values();
            $from = $ordered->search(fn (Model $sibling) => $sibling->is($this));
            $to = $direction === 'up' ? $from - 1 : $from + 1;

            if ($from === false || ! $ordered->has($to)) {
                return;
            }

            $moved = $ordered->pull($from);
            $ordered = $ordered->values();
            $ordered->splice($to, 0, [$moved]);
            // Renumbers everything, because old records may share the same position.
            $ordered->values()->each(fn (Model $sibling, int $index) => $sibling->update(['position' => $index + 1]));
        });
    }
}
