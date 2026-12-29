<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Store;
use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public menu: {slug}.yourdomain.com -> current store.
 * Needs config('app.base_domain') (env APP_BASE_DOMAIN, e.g. "localhost" in dev).
 */
class ResolveStoreFromHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $suffix = '.'.config('app.base_domain');
        $host = $request->getHost();

        abort_unless(str_ends_with($host, $suffix), 404);

        $slug = substr($host, 0, -strlen($suffix));
        abort_if(in_array($slug, Store::RESERVED_SLUGS, true), 404);

        $store = Store::where('slug', $slug)->firstOrFail();

        app(CurrentStore::class)->set($store);
        $request->attributes->set('store', $store);

        return $next($request);
    }
}
