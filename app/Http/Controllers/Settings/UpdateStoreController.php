<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreDetailsRequest;
use App\Support\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UpdateStoreController extends Controller
{
    public function __invoke(StoreDetailsRequest $request, CurrentStore $currentStore): RedirectResponse
    {
        $currentStore->get()?->update($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Dados da loja atualizados.']);

        return back();
    }
}
