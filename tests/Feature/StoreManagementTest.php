<?php

declare(strict_types=1);

use App\Models\DeliveryZone;
use App\Models\Store;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->store = Store::factory()->create(['is_open' => false]);
    $this->actingAs($this->store->owner);
});

function addProductOnSale(Store $store): void
{
    $store->categories()->create(['name' => 'Pizzas'])
        ->products()->create(['store_id' => $store->id, 'name' => 'Margherita', 'price_cents' => 4200]);
}

it('opens and closes the store, which the public menu shows', function () {
    addProductOnSale($this->store);

    foreach ([true, true, false] as $isOpen) {
        $this->patch(route('store.status'), ['is_open' => $isOpen])->assertInertiaFlashMissing('toast');

        $this->get(route('menu', $this->store->slug))
            ->assertInertia(fn (Assert $page) => $page->where('store.is_open', $isOpen));
    }
});

it('does not open a store where nobody could finish an order', function (Closure $prepare) {
    $prepare($this->store);

    $this->patch(route('store.status'), ['is_open' => true])->assertInertiaFlash('toast.type', 'error');

    expect($this->store->fresh()->is_open)->toBeFalse();
})->with([
    'no product' => [fn (Store $store) => null],
    'paused product' => [function (Store $store) {
        addProductOnSale($store);
        $store->products()->update(['is_active' => false]);
    }],
    'required group without enough active options' => [function (Store $store) {
        addProductOnSale($store);
        $group = $store->optionGroups()->create(['name' => 'Tamanho', 'min_select' => 2, 'max_select' => 2]);
        $group->options()->create(['store_id' => $store->id, 'name' => 'P', 'price_cents' => 0]);
        $group->options()->create(['store_id' => $store->id, 'name' => 'G', 'price_cents' => 0, 'is_active' => false]);
        $store->products()->sole()->optionGroups()->attach($group);
    }],
    'only delivery, without neighborhoods' => [function (Store $store) {
        addProductOnSale($store);
        $store->update(['accepts_pickup' => false]);
    }],
]);

it('warns when an open store can no longer sell, and still lets it close', function () {
    $this->store->update(['is_open' => true]);

    $this->get(route('catalog'))
        ->assertInertia(fn (Assert $page) => $page->where('store.missing_to_sell', 'Falta um produto disponível no cardápio.'));
    $this->patch(route('store.status'), ['is_open' => false]);

    expect($this->store->fresh()->is_open)->toBeFalse();
});

it('opens a store whose product has optional or complete groups', function () {
    addProductOnSale($this->store);
    foreach ([['Extras', 0], ['Tamanho', 1]] as [$name, $min]) {
        $group = $this->store->optionGroups()->create(['name' => $name, 'min_select' => $min, 'max_select' => 1]);
        $this->store->products()->sole()->optionGroups()->attach($group);
    }
    $group->options()->create(['store_id' => $this->store->id, 'name' => 'G', 'price_cents' => 0]);

    $this->patch(route('store.status'), ['is_open' => true])->assertInertiaFlashMissing('toast');

    expect($this->store->fresh()->is_open)->toBeTrue();
});

it('does not send the whole store record together with the user', function () {
    $this->get(route('catalog'))->assertInertia(fn (Assert $page) => $page->has('auth.user.id')->missing('auth.user.store'));
});

it('manages the neighborhoods of the own store only', function () {
    $foreign = DeliveryZone::create(['store_id' => Store::factory()->create()->id, 'name' => 'Centro', 'fee_cents' => 100]);
    $data = ['name' => 'Centro', 'fee_cents' => 500, 'is_active' => true];

    $this->post(route('delivery.zones.store'), $data)->assertValid();
    $this->post(route('delivery.zones.store'), $data)->assertInvalid(['name']);
    $zone = $this->store->deliveryZones()->sole();
    $this->patch(route('delivery.zones.update', $zone), [...$data, 'fee_cents' => 700])->assertValid();
    expect($zone->fresh()->fee_cents)->toBe(700);

    $this->patch(route('delivery.zones.update', $foreign), $data)->assertNotFound();
    $this->delete(route('delivery.zones.destroy', $foreign))->assertNotFound();
    $this->get(route('delivery.edit'))->assertInertia(fn (Assert $page) => $page->has('zones', 1));

    $this->delete(route('delivery.zones.destroy', $zone));
    expect($zone->fresh())->toBeNull();
});

it('updates how the store delivers, keeping at least one way', function () {
    $data = ['accepts_delivery' => true, 'accepts_pickup' => false, 'min_order_cents' => 3000, 'delivery_time_minutes' => 45, 'pickup_time_minutes' => null];

    $this->patch(route('delivery.update'), $data)->assertValid();
    expect($this->store->fresh()->only(array_keys($data)))->toEqual($data);

    $this->patch(route('delivery.update'), [...$data, 'accepts_delivery' => false])->assertInvalid(['accepts_delivery']);
});

it('updates the store details but never its address on the web', function () {
    $slug = $this->store->slug;

    $this->patch(route('store.update'), [
        'name' => 'Nova', 'whatsapp' => '(11) 90000-0000', 'state' => 'sp', 'zip_code' => '01000-000', 'slug' => 'outro',
    ])->assertValid();
    expect($this->store->fresh())->name->toBe('Nova')->whatsapp->toBe('11900000000')->state->toBe('SP')->slug->toBe($slug);

    $this->patch(route('store.update'), ['name' => '', 'whatsapp' => '123', 'zip_code' => '1'])->assertInvalid(['name', 'whatsapp', 'zip_code']);
});

it('shows the logo, the cover and the color in the public menu, and replaces the old files', function () {
    Storage::fake('public');
    $this->patch(route('store.appearance'), [
        'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
        'cover' => UploadedFile::fake()->image('cover.jpg', 2400, 900),
        'brand_color' => '#1f4e8c',
    ])->assertValid();
    $saved = $this->store->fresh();

    $this->get(route('menu', $saved->slug))->assertInertia(fn (Assert $page) => $page
        ->where('store.logo_url', Storage::disk('public')->url($saved->logo_path))
        ->where('store.cover_url', Storage::disk('public')->url($saved->cover_path))
        ->where('store.brand_color', '#1f4e8c'));

    $this->patch(route('store.appearance'), ['logo' => UploadedFile::fake()->image('new.png'), 'remove_cover' => true, 'brand_color' => null])->assertValid();
    expect($this->store->fresh())->cover_path->toBeNull()->brand_color->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBe([$this->store->fresh()->logo_path]);
});

it('rejects colors that hide the white text of the buttons, and files that are not photos', function () {
    foreach (['#ffcc00', '#777777', 'red', '#c8401b;color:red'] as $color) {
        $this->patch(route('store.appearance'), ['brand_color' => $color])->assertInvalid(['brand_color']);
    }
    $this->patch(route('store.appearance'), ['brand_color' => '#c8401b'])->assertValid();
    $this->patch(route('store.appearance'), ['logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml')])->assertInvalid(['logo']);
});

it('follows the business hours and tells the customer when the store opens', function () {
    $this->store->update(['is_open' => true]);
    $shifts = [
        ['weekday' => 5, 'opens_at' => '11:00', 'closes_at' => '14:00'],
        ['weekday' => 5, 'opens_at' => '18:30', 'closes_at' => '02:00'],
    ];
    $this->patch(route('hours.update'), ['follows_hours' => true, 'shifts' => $shifts])->assertValid();
    // Saving again replaces the shifts.
    $this->patch(route('hours.update'), ['follows_hours' => true, 'shifts' => $shifts])->assertValid();
    $this->get(route('hours.edit'))->assertInertia(fn (Assert $page) => $page->where('shifts', $shifts));

    foreach ([
        '2026-01-02 12:00' => [true, null], // Friday
        '2026-01-02 09:00' => [false, 'Abre hoje às 11h'],
        '2026-01-02 14:00' => [false, 'Abre hoje às 18h30'],
        '2026-01-03 01:59' => [true, null],
        '2026-01-03 02:00' => [false, 'Abre sexta às 11h'],
        '2026-01-01 20:00' => [false, 'Abre amanhã às 11h'],
    ] as $now => [$isOpen, $label]) {
        $this->travelTo($now);
        $this->get(route('menu', $this->store->slug))
            ->assertInertia(fn (Assert $page) => $page->where('store.is_open', $isOpen)->where('store.opens_label', $label));
    }

    $this->patch(route('hours.update'), ['follows_hours' => false, 'shifts' => []])->assertValid();
    expect($this->store->fresh())->isOpenNow()->toBeTrue()->nextOpeningLabel()->toBeNull();
});

it('finds the next opening a week later, on the same weekday', function () {
    $this->store->update(['is_open' => true]);
    $this->store->businessHours()->create(['weekday' => 5, 'opens_at' => '11:00', 'closes_at' => '14:00']);

    $this->travelTo('2026-01-02 15:00');
    expect($this->store->nextOpeningLabel())->toBe('Abre sexta às 11h');
});

it('rejects invalid business hours and never touches another store', function () {
    $other = Store::factory()->create();
    $other->businessHours()->create(['weekday' => 1, 'opens_at' => '08:00', 'closes_at' => '12:00']);
    $save = fn (array $shifts) => $this->patch(route('hours.update'), ['follows_hours' => true, 'shifts' => $shifts]);

    $save([])->assertInvalid(['shifts']);
    $save([['weekday' => 7, 'opens_at' => '08:00', 'closes_at' => '12:00']])->assertInvalid(['shifts.0.weekday']);
    $save([['weekday' => 1, 'opens_at' => '', 'closes_at' => '25:00']])->assertInvalid(['shifts.0.opens_at', 'shifts.0.closes_at']);
    $save([['weekday' => 1, 'opens_at' => '18:00', 'closes_at' => '18:00']])->assertInvalid(['shifts.0.closes_at']);
    $save([['weekday' => 1, 'opens_at' => '00:00', 'closes_at' => '00:00']])->assertValid();

    expect($this->store->businessHours()->count())->toBe(1)
        ->and($other->businessHours()->withoutGlobalScope('store')->count())->toBe(1);
});
