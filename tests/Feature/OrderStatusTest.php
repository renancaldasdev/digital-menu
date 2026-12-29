<?php

declare(strict_types=1);

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Store;
use Inertia\Testing\AssertableInertia as Assert;

it('takes the order through every step the board offers', function (FulfillmentType $type, array $steps) {
    $order = Order::factory()->create(['fulfillment_type' => $type]);
    $this->actingAs($order->store->owner);

    foreach ($steps as $label => $status) {
        $action = null;
        $this->get(route('dashboard'))->assertInertia(function (Assert $page) use (&$action) {
            $action = collect($page->toArray()['props']['columns'])->pluck('orders')->flatten(1)->sole()['action'];
        });
        expect($action)->toBe(['status' => $status, 'label' => $label]);

        $this->patch(route('orders.update', $order), ['status' => $action['status']])->assertRedirect();
        expect($order->fresh()->status->value)->toBe($status);
    }

    expect($order->fresh()->nextStatus())->toBeNull();
})->with([
    'delivery' => [FulfillmentType::Delivery, [
        'Aceitar' => 'confirmed', 'Iniciar preparo' => 'preparing', 'Saiu para entrega' => 'out_for_delivery', 'Concluir' => 'completed',
    ]],
    'pickup' => [FulfillmentType::Pickup, [
        'Aceitar' => 'confirmed', 'Iniciar preparo' => 'preparing', 'Concluir' => 'completed',
    ]],
]);

it('does not skip steps', function () {
    $order = Order::factory()->create();

    $this->actingAs($order->store->owner)
        ->patch(route('orders.update', $order), ['status' => 'preparing'])
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'error');

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('records a second click only once', function () {
    $order = Order::factory()->create();
    $this->actingAs($order->store->owner);

    $this->patch(route('orders.update', $order), ['status' => 'confirmed']);
    $this->patch(route('orders.update', $order), ['status' => 'confirmed'])->assertInertiaFlashMissing('toast');

    expect($order->statusHistories()->count())->toBe(2);
});

it('does not let guests or another store change the order', function () {
    $order = Order::factory()->create();

    $this->patch(route('orders.update', $order), ['status' => 'confirmed'])->assertRedirect(route('login'));
    $this->actingAs(Store::factory()->create()->owner)
        ->patch(route('orders.update', $order), ['status' => 'confirmed'])->assertNotFound();

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('cancels an open order and tells the customer', function (OrderStatus $status, string $label) {
    $order = Order::factory()->create(['status' => $status]);
    $this->actingAs($order->store->owner);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => expect(
        collect($page->toArray()['props']['columns'])->pluck('orders')->flatten(1)->sole()['cancel_label']
    )->toBe($label));
    $this->patch(route('orders.update', $order), ['status' => 'cancelled', 'reason' => 'Acabou a massa'])
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success');

    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($order->statusHistories()->where('status', OrderStatus::Cancelled)->sole()->reason)->toBe('Acabou a massa');
    $this->get(route('menu.order', [$order->store->slug, $order->public_id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('order.is_cancelled', true)
            ->missing('order.reason'));
})->with([
    [OrderStatus::Pending, 'Recusar pedido'],
    [OrderStatus::Confirmed, 'Cancelar pedido'],
    [OrderStatus::Preparing, 'Cancelar pedido'],
    [OrderStatus::OutForDelivery, 'Cancelar pedido'],
]);

it('does not cancel a completed order', function () {
    $order = Order::factory()->create(['status' => OrderStatus::Completed]);

    $this->actingAs($order->store->owner)
        ->patch(route('orders.update', $order), ['status' => 'cancelled', 'reason' => 'Acabou a massa'])
        ->assertInertiaFlash('toast.type', 'error');

    expect($order->fresh()->status)->toBe(OrderStatus::Completed);
});

it('requires a reason to cancel', function (?string $reason) {
    $order = Order::factory()->create();

    $this->actingAs($order->store->owner)
        ->patch(route('orders.update', $order), ['status' => 'cancelled', 'reason' => $reason])
        ->assertInvalid(['reason']);

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
})->with(['missing' => null, 'blank' => '   ', 'too long' => str_repeat('a', 256)]);
