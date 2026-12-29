<?php

declare(strict_types=1);

namespace App\Http\Controllers\OptionGroup;

use App\Http\Controllers\Controller;
use App\Http\Requests\AvailabilityRequest;
use App\Models\Option;
use Illuminate\Http\RedirectResponse;

/** Paused options leave the menu but stay in the panel. */
class UpdateOptionAvailabilityController extends Controller
{
    public function __invoke(AvailabilityRequest $request, Option $option): RedirectResponse
    {
        $option->update($request->validated());

        return back();
    }
}
