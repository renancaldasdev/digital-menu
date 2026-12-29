<?php

declare(strict_types=1);

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

/** Paused products leave the menu but stay in the panel. */
class UpdateProductAvailabilityController extends Controller
{
    public function __invoke(AvailabilityRequest $request, Product $product): RedirectResponse
    {
        $product->update($request->validated());

        return back();
    }
}
