<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                // The middleware loads the store into the user, and the whole record would go along.
                'user' => $request->user()?->withoutRelations(),
            ],
            'store' => function () use ($request): ?array {
                $store = $request->user()?->store;

                return $store ? [
                    'id' => $store->id,
                    'name' => $store->name,
                    'menu_url' => route('menu', $store->slug),
                    'logo_url' => $store->logo_path ? Storage::disk('public')->url($store->logo_path) : null,
                    'is_open' => $store->is_open,
                    'is_open_now' => $store->isOpenNow(),
                    'opens_label' => $store->nextOpeningLabel(),
                    'missing_to_sell' => $store->is_open ? $store->missingToSell() : null,
                ] : null;
            },
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
