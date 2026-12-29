<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Option;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoStoreSeeder;
use Illuminate\Support\Facades\Hash;

it('creates an open demo store with categories, products and options', function () {
    $this->seed(DatabaseSeeder::class);

    $store = Store::where('slug', DemoStoreSeeder::SLUG)->sole();
    $margherita = $store->products()->where('name', 'Margherita')->sole();

    expect($store->isOpenNow())->toBeTrue()
        ->and($store->categories->pluck('name')->all())->toBe(['Pizzas', 'Massas', 'Bebidas', 'Sobremesas'])
        ->and($margherita->optionGroups->pluck('name')->all())->toBe(['Tamanho', 'Borda', 'Adicionais'])
        ->and($margherita->optionGroups->first()->options)->toHaveCount(3)
        ->and(Option::where('store_id', '!=', $store->id)->exists())->toBeFalse();
});

it('can run again without duplicating the demo store', function () {
    $this->seed(DemoStoreSeeder::class);
    $products = Product::count();

    $this->seed(DemoStoreSeeder::class);

    expect(Store::count())->toBe(1)->and(Product::count())->toBe($products);
});

it('adds delivery zones to a demo store that has none', function () {
    $this->seed(DemoStoreSeeder::class);
    $store = Store::sole();
    $store->deliveryZones()->delete();

    $this->seed(DemoStoreSeeder::class);
    $this->seed(DemoStoreSeeder::class);

    expect($store->deliveryZones()->count())->toBe(3);
});

it('does not use the known password outside the local environment', function () {
    $this->seed(DemoStoreSeeder::class);

    expect(Hash::check('password', Store::sole()->owner->password))->toBeFalse();
});

it('creates demo orders once, only in the local environment', function () {
    $this->seed(DatabaseSeeder::class);
    expect(Order::count())->toBe(0);

    app()->detectEnvironment(fn () => 'local');
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    // Portuguesa 47 + Grande 12, two sodas 14, delivery 6.
    expect(Order::orderBy('number')->first())
        ->total_cents->toBe(7900)
        ->status->toBe(OrderStatus::OutForDelivery)
        ->statusHistories->toHaveCount(4)
        ->and(Order::pluck('number')->all())->toBe([1, 2, 3, 4, 5]);
});
