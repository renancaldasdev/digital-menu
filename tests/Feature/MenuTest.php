<?php

declare(strict_types=1);

use App\Models\Product;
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

it('hides products whose required options are not available', function (int $min, int $max, int $activeOptions) {
    $store = Store::factory()->create();
    $product = createProductWithGroup($store, $min, $max, $activeOptions);

    $this->get(route('menu', $store->slug))->assertInertia(fn (Assert $page) => $page->has('categories', 0));
    $this->get(route('menu.cart', $store->slug))->assertInertia(fn (Assert $page) => $page->has('products', 0));
    $this->get(route('menu.product', [$store->slug, $product->public_id]))->assertNotFound();
})->with([
    'no active option' => [1, 1, 0],
    'fewer options than the minimum' => [2, 3, 1],
    'minimum above the maximum' => [2, 1, 3],
]);

it('shows a product with its groups, limits and active options', function () {
    $store = Store::factory()->create();
    $product = createProductWithGroup($store, 1, 2, 2);
    $group = $product->optionGroups()->sole();
    $group->options()->create(['store_id' => $store->id, 'name' => 'Pausada', 'price_cents' => 100, 'is_active' => false]);

    $this->get(route('menu.product', [$store->slug, $product->public_id]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Product')
        ->where('store.name', $store->name)
        ->where('product.id', $product->public_id)
        ->where('product.price_cents', 2000)
        ->has('product.option_groups', 1)
        ->where('product.option_groups.0.min_select', 1)
        ->where('product.option_groups.0.max_select', 2)
        ->has('product.option_groups.0.options', 2)
        ->where('product.option_groups.0.options.1.price_cents', 500)
        ->missing('product.store_id'));
});

it('keeps an optional group without active options out of the product', function () {
    $store = Store::factory()->create();
    $product = createProductWithGroup($store, 0, 1, 0);

    $this->get(route('menu.product', [$store->slug, $product->public_id]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('product.option_groups', 0));
});

it('returns 404 for a product that is paused, in a paused category or from another store', function () {
    $store = Store::factory()->create();
    $paused = createProductWithGroup($store, 0, 1, 1);
    $paused->update(['is_active' => false]);
    $inPausedCategory = createProductWithGroup($store, 0, 1, 1);
    $inPausedCategory->category->update(['is_active' => false]);
    $fromAnotherStore = createProductWithGroup(Store::factory()->create(), 0, 1, 1);

    foreach ([$paused, $inPausedCategory, $fromAnotherStore] as $product) {
        $this->get(route('menu.product', [$store->slug, $product->public_id]))->assertNotFound();
    }
});

it('does not open a product by its sequential id', function () {
    $store = Store::factory()->create();
    $product = createProductWithGroup($store, 0, 1, 1);

    $this->get("http://{$store->slug}.localhost/products/{$product->id}")->assertNotFound();
});

it('gives the cart only the products on sale in the store', function () {
    $store = Store::factory()->create();
    $product = createProductWithGroup($store, 1, 1, 1);
    createProductWithGroup($store, 1, 1, 1)->update(['is_active' => false]);
    createProductWithGroup(Store::factory()->create(), 1, 1, 1);

    $this->get(route('menu.cart', $store->slug))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Cart')
        ->has('products', 1)
        ->where('products.0.id', $product->public_id)
        ->has('products.0.option_groups.0.options', 1));
});

it('returns 404 for a store that does not exist', function () {
    $this->get('http://nao-existe.localhost/')->assertNotFound();
});

it('resolves slugs that only start with a reserved word', function () {
    Store::factory()->create(['slug' => 'app-burger']);

    $this->get('http://app-burger.localhost/')->assertInertia(fn (Assert $page) => $page->component('Menu'));
});

function createProductWithGroup(Store $store, int $min, int $max, int $activeOptions): Product
{
    $category = $store->categories()->create(['name' => 'Lanches']);
    $product = $category->products()->create(['store_id' => $store->id, 'name' => 'X-Salada', 'price_cents' => 2000]);
    $group = $store->optionGroups()->create(['name' => 'Adicionais', 'min_select' => $min, 'max_select' => $max]);
    $product->optionGroups()->attach($group);

    for ($position = 0; $position < $activeOptions; $position++) {
        $group->options()->create([
            'store_id' => $store->id, 'name' => "Opção {$position}", 'price_cents' => $position * 500, 'position' => $position,
        ]);
    }

    return $product;
}
