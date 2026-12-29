<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** How the store hands over the orders: delivery, pickup, times, minimum and the neighborhoods served. */
class DeliveryController extends Controller
{
    public function edit(CurrentStore $currentStore): Response
    {
        return Inertia::render('Delivery', [
            'settings' => $currentStore->get()?->only([
                'accepts_delivery', 'accepts_pickup', 'min_order_cents', 'delivery_time_minutes', 'pickup_time_minutes',
            ]),
            'zones' => DeliveryZone::query()->orderBy('name')->get()->map(fn (DeliveryZone $zone) => [
                'id' => $zone->public_id,
                'name' => $zone->name,
                'fee' => Money::format($zone->fee_cents),
                'fee_cents' => $zone->fee_cents,
                'is_active' => $zone->is_active,
            ]),
        ]);
    }

    public function update(Request $request, CurrentStore $currentStore): RedirectResponse
    {
        $data = $request->validate([
            'accepts_delivery' => ['required', 'boolean'],
            'accepts_pickup' => ['required', 'boolean'],
            'min_order_cents' => ['required', 'integer', 'between:0,9999999'],
            'delivery_time_minutes' => ['nullable', 'integer', 'between:1,600'],
            'pickup_time_minutes' => ['nullable', 'integer', 'between:1,600'],
        ], [
            'min_order_cents.*' => 'Informe um valor válido, por exemplo 30,00.',
            '*_minutes.*' => 'Informe o tempo em minutos, de 1 a 600.',
        ]);

        if (! $request->boolean('accepts_delivery') && ! $request->boolean('accepts_pickup')) {
            throw ValidationException::withMessages(['accepts_delivery' => 'Ative a entrega ou a retirada.']);
        }

        $currentStore->get()?->update($data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Entrega atualizada.']);

        return back();
    }

    public function storeZone(Request $request): RedirectResponse
    {
        DeliveryZone::create($this->validatedZone($request));

        return back();
    }

    public function updateZone(Request $request, DeliveryZone $zone): RedirectResponse
    {
        $zone->update($this->validatedZone($request, $zone));

        return back();
    }

    public function destroyZone(DeliveryZone $zone): RedirectResponse
    {
        $zone->delete();

        return back();
    }

    /** @return array<string, mixed> */
    private function validatedZone(Request $request, ?DeliveryZone $zone = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('delivery_zones')->where('store_id', app(CurrentStore::class)->id())->ignore($zone),
            ],
            'fee_cents' => ['required', 'integer', 'between:0,9999999'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.unique' => 'Este bairro já está cadastrado.',
            'fee_cents.*' => 'Informe uma taxa válida, por exemplo 5,00.',
        ]);
    }
}
