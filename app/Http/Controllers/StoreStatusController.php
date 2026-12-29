<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Opens or closes the store. The request says which, so a second click or a stale screen cannot invert it. */
class StoreStatusController extends Controller
{
    public function __invoke(Request $request, CurrentStore $currentStore): RedirectResponse
    {
        $request->validate(['is_open' => ['required', 'boolean']]);
        $store = $currentStore->get();
        abort_if($store === null, 403);

        $isOpening = $request->boolean('is_open');
        $missing = $isOpening ? $store->missingToSell() : null;

        if ($missing !== null) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "Não foi possível abrir a loja. {$missing}"]);

            return back();
        }

        $store->update(['is_open' => $isOpening]);

        return back();
    }
}
