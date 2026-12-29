<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Merchant panel (app.yourdomain.com): the store is the one owned by the logged user. */
class SetStoreFromUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $store = $request->user()?->store;

        // TODO: redirect to the store onboarding screen when the user has no store yet.
        abort_if($store === null, 403);

        app(CurrentStore::class)->set($store);

        return $next($request);
    }
}
