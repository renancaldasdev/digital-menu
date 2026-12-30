<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Events\OrdersChanged;
use App\Models\Order;
use App\Models\Store;
use App\Services\OrderService;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;

it('counts only the orders of the store that wait for an answer', function () {
    $store = Store::factory()->create();
    Order::factory()->for($store)->count(2)->create();
    Order::factory()->for($store)->create(['status' => OrderStatus::Confirmed]);
    Order::factory()->for($store)->create(['status' => OrderStatus::Cancelled]);
    Order::factory()->create();

    $this->actingAs($store->owner)->getJson(route('orders.pending'))->assertOk()->assertExactJson(['count' => 2]);
});

it('does not count orders for guests', function () {
    $this->getJson(route('orders.pending'))->assertUnauthorized();
});

it('tells the panel of the store when an order arrives and when it is answered', function () {
    $store = Store::factory()->create();
    Event::fake([OrdersChanged::class]);

    $order = Order::factory()->for($store)->create();
    app(OrderService::class)->changeStatus($order, OrderStatus::Confirmed);

    Event::assertDispatchedTimes(OrdersChanged::class, 2);
    Event::assertDispatched(OrdersChanged::class, fn (OrdersChanged $event) => $event->broadcastOn()->name === "private-stores.{$store->id}");
});

it('stays silent when the order is not saved', function () {
    $store = Store::factory()->create();
    Event::fake([OrdersChanged::class]);

    DB::beginTransaction();
    Order::factory()->for($store)->create();
    DB::rollBack();

    Event::assertNotDispatched(OrdersChanged::class);
});

it('saves the order when the websocket server is down', function () {
    Exceptions::fake();
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'key',
        'broadcasting.connections.reverb.secret' => 'secret',
        'broadcasting.connections.reverb.app_id' => 'id',
        'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 1, 'scheme' => 'http', 'useTLS' => false],
    ]);

    expect(Order::factory()->create()->fresh())->not->toBeNull();
    Exceptions::assertReported(BroadcastException::class);
});

it('lets only the owner listen to the store', function () {
    // The null driver of the tests accepts everyone.
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'key',
        'broadcasting.connections.reverb.secret' => 'secret',
        'broadcasting.connections.reverb.app_id' => 'id',
    ]);
    require base_path('routes/channels.php');

    $store = Store::factory()->create();
    $listen = fn () => $this->postJson('/broadcasting/auth', ['socket_id' => '1.1', 'channel_name' => "private-stores.{$store->id}"]);

    $listen()->assertForbidden();
    $this->actingAs(Store::factory()->create()->owner);
    $listen()->assertForbidden();
    $this->actingAs($store->owner);
    $listen()->assertOk()->assertJsonStructure(['auth']);
});
