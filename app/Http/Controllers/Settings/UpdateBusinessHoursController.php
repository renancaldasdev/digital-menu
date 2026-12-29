<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\BusinessHoursRequest;
use App\Services\StoreService;
use App\Support\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** Weekly shifts. A store without shifts opens and closes only by the switch. */
class UpdateBusinessHoursController extends Controller
{
    public function __invoke(BusinessHoursRequest $request, CurrentStore $currentStore, StoreService $stores): RedirectResponse
    {
        $store = $currentStore->get();
        abort_if($store === null, 403);

        $stores->replaceBusinessHours($store, $request->validated('shifts') ?? []);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horários atualizados.']);

        return back();
    }
}
