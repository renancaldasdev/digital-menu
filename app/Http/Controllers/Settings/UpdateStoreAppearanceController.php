<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreAppearanceRequest;
use App\Services\StoreService;
use App\Support\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Logo, cover and brand color of the public menu. */
class UpdateStoreAppearanceController extends Controller
{
    public function __invoke(StoreAppearanceRequest $request, CurrentStore $currentStore, StoreService $stores): RedirectResponse
    {
        $store = $currentStore->get();
        abort_if($store === null, 403);

        $stores->updateAppearance($store, $request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Aparência atualizada.']);

        return back();
    }
}
