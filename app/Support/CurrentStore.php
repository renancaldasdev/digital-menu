<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Store;

/**
 * Holds the store (tenant) of the current request.
 * Register as scoped in AppServiceProvider::register():
 *   $this->app->scoped(\App\Support\CurrentStore::class);
 *
 * In queue jobs and commands nothing sets it, so call set() explicitly
 * (otherwise BelongsToStore models are NOT filtered).
 */
class CurrentStore
{
    private ?Store $store = null;

    public function set(Store $store): void
    {
        $this->store = $store;
    }

    public function get(): ?Store
    {
        return $this->store;
    }

    public function has(): bool
    {
        return $this->store !== null;
    }

    public function id(): ?int
    {
        return $this->store?->getKey();
    }

    public function forget(): void
    {
        $this->store = null;
    }
}
