<?php

declare(strict_types=1);

use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use Database\Seeders\DemoStoreSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(DemoStoreSeeder::class);
    $this->store = Store::sole();
    // The demo store only simulates, so these tests use its menu under another address.
    $this->store->update(['slug' => 'forno']);
});

/** Two large Margheritas with Catupiry (62,00 each) delivered to Centro (4,00). */
function checkoutPayload(Store $store, array $changes = []): array
{
    return [
        'order_id' => (string) Str::ulid(),
        'expected_total_cents' => 12800,
        'items' => [[
            'product_id' => $store->products()->where('name', 'Margherita')->sole()->public_id,
            'option_ids' => demoOptions($store, ['Grande (8 fatias)', 'Catupiry']),
            'quantity' => 2,
            'notes' => 'sem cebola',
        ]],
        'fulfillment_type' => 'delivery',
        'customer_name' => 'Ana Souza',
        'customer_phone' => '(11) 91234-5678',
        'delivery_zone_id' => $store->deliveryZones()->where('name', 'Centro')->sole()->public_id,
        'address' => 'Rua das Flores, 120',
        'address_complement' => null,
        'payment_method' => 'cash',
        'change_for_cents' => 15000,
        ...$changes,
    ];
}

/**
 * @param  list<string>  $names
 * @return list<string>
 */
function demoOptions(Store $store, array $names): array
{
    return $store->optionGroups()->with('options')->get()->pluck('options')->flatten()
        ->whereIn('name', $names)->pluck('public_id')->values()->all();
}

it('creates the order with a copy of names, prices and address', function () {
    $payload = checkoutPayload($this->store);

    $this->post(route('menu.checkout.store', 'forno'), $payload)
        ->assertRedirect(route('menu.order', ['forno', $payload['order_id']]));

    $order = Order::sole();
    expect($order)
        ->public_id->toBe($payload['order_id'])
        ->number->toBe(1)
        ->subtotal_cents->toBe(12400)
        ->delivery_fee_cents->toBe(400)
        ->total_cents->toBe(12800)
        ->change_for_cents->toBe(15000)
        ->payment_method->toBe(PaymentMethod::Cash)
        ->customer_phone->toBe('11912345678')
        ->address_street->toBe('Rua das Flores, 120')
        ->address_neighborhood->toBe('Centro')
        ->and($order->items->sole())
        ->product_name->toBe('Margherita')
        ->unit_price_cents->toBe(4200)
        ->total_cents->toBe(12400)
        ->notes->toBe('sem cebola')
        ->and($order->items->sole()->options->pluck('price_cents', 'option_name')->all())
        ->toBe(['Grande (8 fatias)' => 1200, 'Catupiry' => 800]);
});

it('does not ask for an address on pickup', function () {
    $this->post(route('menu.checkout.store', 'forno'), checkoutPayload($this->store, [
        'fulfillment_type' => 'pickup', 'expected_total_cents' => 12400,
        'delivery_zone_id' => null, 'address' => null,
    ]))->assertSessionHasNoErrors();

    expect(Order::sole())->delivery_fee_cents->toBe(0)->address_street->toBeNull();
});

it('creates one order when the same checkout is sent twice', function () {
    $payload = checkoutPayload($this->store);

    $this->post(route('menu.checkout.store', 'forno'), $payload);
    // A closed store must not turn the retry into an error: the order already exists.
    $this->store->update(['is_open' => false]);

    $this->post(route('menu.checkout.store', 'forno'), $payload)
        ->assertRedirect(route('menu.order', ['forno', $payload['order_id']]));
    expect(Order::count())->toBe(1);
});

it('shows the saved order when a second click arrives while the first is being saved', function () {
    $payload = checkoutPayload($this->store);
    // Products are read after the check for a repeated order and before the transaction.
    Product::retrieved(function () use ($payload) {
        if (Order::doesntExist()) {
            Order::factory()->for($this->store)->create(['public_id' => $payload['order_id'], 'number' => 99]);
        }
    });

    $this->post(route('menu.checkout.store', 'forno'), $payload)
        ->assertRedirect(route('menu.order', ['forno', $payload['order_id']]));
    expect(Order::sole()->number)->toBe(99);
});

it('saves the options of all items in one query', function () {
    $payload = checkoutPayload($this->store, ['expected_total_cents' => 25200, 'change_for_cents' => null]);
    $payload['items'][] = $payload['items'][0];
    DB::enableQueryLog();

    $this->post(route('menu.checkout.store', 'forno'), $payload)->assertSessionHasNoErrors();

    expect(collect(DB::getQueryLog())->filter(fn (array $query) => str_starts_with($query['query'], 'insert into "order_item_options"')))->toHaveCount(1)
        ->and(Order::sole()->items->map(fn ($item) => $item->options->pluck('option_name')->all())->all())
        ->toBe([['Grande (8 fatias)', 'Catupiry'], ['Grande (8 fatias)', 'Catupiry']]);
});

it('keeps the customer name when the phone is already known', function () {
    $this->post(route('menu.checkout.store', 'forno'), checkoutPayload($this->store));
    $this->post(route('menu.checkout.store', 'forno'), checkoutPayload($this->store, [
        'customer_name' => 'Outra Pessoa', 'customer_phone' => '+55 11 91234-5678',
    ]));

    expect($this->store->customers()->sole()->name)->toBe('Ana Souza')
        ->and(Order::pluck('customer_name')->all())->toBe(['Ana Souza', 'Outra Pessoa']);
});

it('rejects the order when the price changed after the customer saw it', function () {
    $payload = checkoutPayload($this->store);
    Product::where('name', 'Margherita')->update(['price_cents' => 4500]);

    $this->post(route('menu.checkout.store', 'forno'), $payload)
        ->assertSessionHasErrors(['items' => 'Os preços mudaram. Confira o novo total e envie de novo.']);
    expect(Order::count())->toBe(0);
});

it('rejects options that break the limits of the product', function (array $options) {
    $payload = checkoutPayload($this->store);
    $payload['items'][0]['option_ids'] = demoOptions($this->store, $options);

    $this->post(route('menu.checkout.store', 'forno'), $payload)->assertSessionHasErrors('items');
    expect(Order::count())->toBe(0);
})->with([
    'required group missing' => [['Catupiry']],
    'above the maximum' => [['Grande (8 fatias)', 'Catupiry', 'Cheddar']],
    'option of another product' => [['Grande (8 fatias)', 'Cola']],
]);

it('rejects a repeated option', function () {
    $payload = checkoutPayload($this->store);
    $payload['items'][0]['option_ids'][] = $payload['items'][0]['option_ids'][0];

    $this->post(route('menu.checkout.store', 'forno'), $payload)->assertSessionHasErrors('items');
});

it('rejects products and zones of another store', function () {
    $other = Store::factory()->create();
    $category = $other->categories()->create(['name' => 'Lanches']);
    $product = $category->products()->create(['store_id' => $other->id, 'name' => 'X-Salada', 'price_cents' => 6200]);
    $zone = $other->deliveryZones()->create(['name' => 'Centro', 'fee_cents' => 400]);

    $this->post(route('menu.checkout.store', 'forno'), checkoutPayload($this->store, [
        'items' => [['product_id' => $product->public_id, 'option_ids' => [], 'quantity' => 2]],
    ]))->assertSessionHasErrors('items');
    $this->post(route('menu.checkout.store', 'forno'), checkoutPayload($this->store, [
        'delivery_zone_id' => $zone->public_id,
    ]))->assertSessionHasErrors('delivery_zone_id');
    expect(Order::count())->toBe(0);
});

it('rejects the order when the store cannot take it', function (array $store, string $field) {
    $this->store->update($store);

    $this->post(route('menu.checkout.store', 'forno'), checkoutPayload($this->store))->assertSessionHasErrors($field);
    expect(Order::count())->toBe(0);
})->with([
    'closed' => [['is_open' => false], 'items'],
    'below the minimum order' => [['min_order_cents' => 12401], 'items'],
    'no delivery' => [['accepts_delivery' => false], 'fulfillment_type'],
]);

it('rejects invalid customer data', function (array $changes, string $field) {
    $this->post(route('menu.checkout.store', 'forno'), checkoutPayload($this->store, $changes))->assertSessionHasErrors($field);
    expect(Order::count())->toBe(0);
})->with([
    'phone without area code' => [['customer_phone' => '91234-5678'], 'customer_phone'],
    'delivery without address' => [['address' => null], 'address'],
    'change below the total' => [['change_for_cents' => 12000], 'change_for_cents'],
    'empty cart' => [['items' => []], 'items'],
]);

it('rejects quantities outside 1 to 99', function (int $quantity) {
    $payload = checkoutPayload($this->store);
    $payload['items'][0]['quantity'] = $quantity;

    $this->post(route('menu.checkout.store', 'forno'), $payload)->assertSessionHasErrors('items.0.quantity');
})->with([0, 100]);

it('limits how many orders the same visitor can send', function () {
    foreach (range(1, 10) as $_) {
        $this->post(route('menu.checkout.store', 'forno'), []);
    }

    $this->postJson(route('menu.checkout.store', 'forno'), [])->assertTooManyRequests();
});

it('shows the order without personal data, only in its own store', function () {
    $payload = checkoutPayload($this->store);
    $this->post(route('menu.checkout.store', 'forno'), $payload);
    $other = Store::factory()->create();

    $this->get(route('menu.order', ['forno', $payload['order_id']]))
        ->assertOk()
        ->assertDontSee('91234')
        ->assertDontSee('Rua das Flores')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Order')
            ->where('order.number', 1)
            ->where('order.status', 'Novo pedido')
            ->where('order.total', 'R$ 128,00')
            ->where('whatsappUrl', fn (string $url) => str_starts_with($url, 'https://wa.me/5511900000000?text=')));
    $this->get(route('menu.order', [$other->slug, $payload['order_id']]))->assertNotFound();
});

it('only simulates the order in the demo store', function () {
    $this->store->update(['slug' => DemoStoreSeeder::SLUG]);
    $payload = checkoutPayload($this->store);

    $this->post(route('menu.checkout.store', 'demo'), $payload)
        ->assertRedirect(route('menu.order', ['demo', $payload['order_id']]));

    expect(Order::count())->toBe(0)
        ->and($this->store->customers()->count())->toBe(0)
        ->and($this->store->fresh()->last_order_number)->toBe(0);
    $this->get(route('menu.order', ['demo', $payload['order_id']]))->assertInertia(fn (Assert $page) => $page
        ->where('store.is_demo', true)
        ->where('order.total', 'R$ 128,00')
        ->where('order.payment', 'Dinheiro na entrega')
        ->has('order.items', 1)
        ->where('whatsappUrl', null));
    $this->get(route('menu.order', ['demo', (string) Str::ulid()]))->assertNotFound();
});
