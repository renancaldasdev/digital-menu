<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\StoreService;
use App\Support\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Opens or closes the store. The request says which, so a second click or a stale screen cannot invert it. */
class StoreStatusController extends Controller
{
    public function __invoke(Request $request, CurrentStore $currentStore, StoreService $stores): RedirectResponse
    {
        $request->validate(['is_open' => ['required', 'boolean']]);
        $store = $currentStore->get();
        abort_if($store === null, 403);

        $missing = $stores->setOpen($store, $request->boolean('is_open'));

        if ($missing !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "Não foi possível abrir a loja. {$missing}"]);
        }

        return back();
    }
}
