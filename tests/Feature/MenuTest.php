<?php

declare(strict_types=1);

use App\Models\Store;
use Database\Seeders\DemoStoreSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the menu of the store in the subdomain', function () {
    $this->seed(DemoStoreSeeder::class);

    $this->get('http://demo.localhost/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Menu')
        ->where('store.name', 'Forno & Brasa')
        ->where('store.is_open', true)
        ->where('store.min_order', 'R$ 30,00')
        ->has('categories', 4)
        ->where('categories.0.products.0.name', 'Margherita')
        ->where('categories.0.products.0.price', 'a partir de R$ 42,00')
        // Free options (flavor) do not change the price.
        ->where('categories.2.products.0.price', 'R$ 7,00')
        ->missing('store.user_id')
        ->missing('store.last_order_number'));
});

it('adds the cheapest required option to the price', function () {
    $this->seed(DemoStoreSeeder::class);
    $store = Store::sole();
    $store->optionGroups()->where('name', 'Tamanho')->sole()->options()->where('price_cents', 0)->update(['is_active' => false]);

    $this->get('http://demo.localhost/')->assertInertia(fn (Assert $page) => $page
        ->where('categories.0.products.0.price', 'a partir de R$ 54,00'));
});

it('hides inactive products, categories without products and other stores', function () {
    $store = Store::factory()->create();
    $category = $store->categories()->create(['name' => 'Lanches']);
    $category->products()->create(['store_id' => $store->id, 'name' => 'X-Salada', 'price_cents' => 2000]);
    $category->products()->create(['store_id' => $store->id, 'name' => 'Pausado', 'price_cents' => 2000, 'is_active' => false]);
    $store->categories()->create(['name' => 'Vazia']);
    $paused = $store->categories()->create(['name' => 'Pausada', 'is_active' => false]);
    $paused->products()->create(['store_id' => $store->id, 'name' => 'Oculto', 'price_cents' => 2000]);
    $this->seed(DemoStoreSeeder::class);

    $this->get(route('menu', $store->slug))->assertInertia(fn (Assert $page) => $page
        ->has('categories', 1)
        ->has('categories.0.products', 1)
        ->where('categories.0.products.0.name', 'X-Salada'));
});

it('shows the lowest active delivery fee', function () {
    $store = Store::factory()->create();
    $store->deliveryZones()->create(['name' => 'Centro', 'fee_cents' => 400]);
    $store->deliveryZones()->create(['name' => 'Jardim', 'fee_cents' => 700]);
    $store->deliveryZones()->create(['name' => 'Pausado', 'fee_cents' => 100, 'is_active' => false]);

    $this->get(route('menu', $store->slug))->assertInertia(fn (Assert $page) => $page
        ->where('store.delivery_fee', 'R$ 4,00'));
});

it('keeps the landing page on the base domain and reserved subdomains', function (string $host) {
    $this->get("http://{$host}/")->assertOk()->assertInertia(fn (Assert $page) => $page->component('Landing'));
})->with(['localhost', 'app.localhost', 'www.localhost']);

it('returns 404 for a store that does not exist', function () {
    $this->get('http://nao-existe.localhost/')->assertNotFound();
});

it('resolves slugs that only start with a reserved word', function () {
    Store::factory()->create(['slug' => 'app-burger']);

    $this->get('http://app-burger.localhost/')->assertInertia(fn (Assert $page) => $page->component('Menu'));
});
