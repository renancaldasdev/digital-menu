<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\BusinessHour;
use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Weekly shifts. A store without shifts opens and closes only by the switch. */
class BusinessHourController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/Hours', [
            'shifts' => BusinessHour::query()->orderBy('opens_at')->get()->map(fn (BusinessHour $shift) => [
                'weekday' => $shift->weekday,
                'opens_at' => substr($shift->opens_at, 0, 5),
                'closes_at' => substr($shift->closes_at, 0, 5),
            ]),
        ]);
    }

    public function update(Request $request, CurrentStore $currentStore): RedirectResponse
    {
        $data = $request->validate([
            'follows_hours' => ['required', 'boolean'],
            'shifts' => ['exclude_if:follows_hours,false', 'required', 'array', 'list', 'max:28'],
            'shifts.*.weekday' => ['required', 'integer', 'between:0,6'],
            'shifts.*.opens_at' => ['required', 'date_format:H:i'],
            'shifts.*.closes_at' => ['bail', 'required', 'date_format:H:i', function (string $attribute, string $closesAt, Closure $fail) use ($request) {
                // Equal times mean 24 hours. Only midnight says that on purpose.
                if ($closesAt !== '00:00' && $closesAt === $request->input(str_replace('closes_at', 'opens_at', $attribute))) {
                    $fail('A loja abre e fecha no mesmo horário. Para 24 horas, use 00:00 nos dois.');
                }
            }],
        ], [
            'shifts.required' => 'Marque pelo menos um dia, ou escolha usar só o interruptor.',
            'shifts.*.*.required' => 'Informe o horário.',
            'shifts.*.*.date_format' => 'Informe um horário válido.',
        ]);

        $store = $currentStore->get();
        abort_if($store === null, 403);

        DB::transaction(function () use ($store, $data) {
            $store->businessHours()->delete();
            $store->businessHours()->createMany($data['shifts'] ?? []);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horários atualizados.']);

        return back();
    }
}
