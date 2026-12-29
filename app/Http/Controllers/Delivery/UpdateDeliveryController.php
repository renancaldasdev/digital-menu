<?php

declare(strict_types=1);

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliverySettingsRequest;
use App\Support\CurrentStore;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UpdateDeliveryController extends Controller
{
    public function __invoke(DeliverySettingsRequest $request, CurrentStore $currentStore): RedirectResponse
    {
        $currentStore->get()?->update($request->validated());
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Entrega atualizada.']);

        return back();
    }
}
