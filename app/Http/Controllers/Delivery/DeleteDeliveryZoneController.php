<?php

declare(strict_types=1);

namespace App\Http\Controllers\Delivery;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use Illuminate\Http\RedirectResponse;

class DeleteDeliveryZoneController extends Controller
{
    public function __invoke(DeliveryZone $zone): RedirectResponse
    {
        $zone->delete();

        return back();
    }
}
