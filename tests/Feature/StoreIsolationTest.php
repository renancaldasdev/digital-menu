<?php

declare(strict_types=1);

use App\Models\Category;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'store.host'])->get('/_test/host/{order}', fn (Order $order) => $order->public_id);
    Route::middleware(['web', 'auth', 'store.user'])->get('/_test/user/{order}', fn (Order $order) => $order->public_id);
});

it('only finds orders of the store in the subdomain', function () {
    $order = Order::factory()->create();
    $otherStore = Store::factory()->create();

    $this->get("http://{$order->store->slug}.localhost/_test/host/{$order->public_id}")
        ->assertOk()
        ->assertSee($order->public_id);

    $this->get("http://{$otherStore->slug}.localhost/_test/host/{$order->public_id}")->assertNotFound();
});

it('returns 404 for hosts without a public store', function (string $host) {
    $order = Order::factory()->create();

    $this->get("http://{$host}/_test/host/{$order->public_id}")->assertNotFound();
})->with([
    'base domain' => 'localhost',
    'reserved slug' => 'app.localhost',
    'unknown slug' => 'nao-existe.localhost',
]);

it('only finds orders of the store owned by the logged user', function () {
    $order = Order::factory()->create();
    $otherStore = Store::factory()->create();

    $this->actingAs($order->store->owner)->get("/_test/user/{$order->public_id}")->assertOk();
    $this->actingAs($otherStore->owner)->get("/_test/user/{$order->public_id}")->assertNotFound();
});

it('returns 403 in the panel when the user has no store', function () {
    $order = Order::factory()->create();

    $this->actingAs(User::factory()->create())->get("/_test/user/{$order->public_id}")->assertForbidden();
});

it('fills store_id with the current store on create', function () {
    $store = Store::factory()->create();
    app(CurrentStore::class)->set($store);

    $category = Category::create(['name' => 'Pizzas']);

    expect($category->store_id)->toBe($store->id);
});
