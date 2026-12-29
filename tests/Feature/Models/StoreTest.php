<?php

declare(strict_types=1);

use App\Models\Order;
use App\Models\Store;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;

it('follows the business hours, including shifts that end after midnight', function (string $now, bool $isOpen) {
    $store = Store::factory()->create();
    // Friday, 18h to 2h
    $store->businessHours()->create(['weekday' => 5, 'opens_at' => '18:00:00', 'closes_at' => '02:00:00']);

    expect($store->isOpenNow(Carbon::parse($now)))->toBe($isOpen);
})->with([
    'before opening' => ['2027-01-01 17:59:00', false],
    'at opening' => ['2027-01-01 18:00:00', true],
    'after midnight' => ['2027-01-02 01:59:00', true],
    'at closing' => ['2027-01-02 02:00:00', false],
]);

it('is closed when the manual switch is off', function () {
    expect(Store::factory()->create(['is_open' => false])->isOpenNow())->toBeFalse();
});

it('goes offline but keeps its data when the owner deletes the account', function () {
    $order = Order::factory()->create();
    $store = $order->store;
    $category = $store->categories()->create(['name' => 'Pizzas']);
    $product = $store->products()->create(['category_id' => $category->id, 'name' => 'Margherita', 'price_cents' => 4200]);
    Route::middleware(['web', 'store.host'])->get('/_test/menu', fn () => 'ok');

    $store->owner->delete();

    $this->assertSoftDeleted($store->owner);
    $this->assertSoftDeleted($store);
    $this->assertNotSoftDeleted($product);
    $this->assertModelExists($order);
    $this->get("http://{$store->slug}.localhost/_test/menu")->assertNotFound();
});
