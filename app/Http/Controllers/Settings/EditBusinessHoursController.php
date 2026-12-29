<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\BusinessHour;
use Inertia\Inertia;
use Inertia\Response;

class EditBusinessHoursController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('settings/Hours', [
            'shifts' => BusinessHour::query()->orderBy('opens_at')->get()->map(fn (BusinessHour $shift) => [
                'weekday' => $shift->weekday,
                'opens_at' => substr($shift->opens_at, 0, 5),
                'closes_at' => substr($shift->closes_at, 0, 5),
            ]),
        ]);
    }
}
