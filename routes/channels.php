<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('stores.{storeId}', fn (User $user, int $storeId): bool => $user->store?->id === $storeId);
