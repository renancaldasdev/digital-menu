<?php

declare(strict_types=1);

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryZoneRequest;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;

class CreateDeliveryZoneController extends Controller
{
    public function __invoke(DeliveryZoneRequest $request): RedirectResponse
    {
        DeliveryZone::create($request->validated());

        return back();
    }
}
