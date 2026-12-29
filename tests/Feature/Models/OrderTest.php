<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Store;

it('numbers orders sequentially per store', function () {
    [$first, $second] = Store::factory()->count(2)->create();

    expect($first->nextOrderNumber())->toBe(1)
        ->and($first->nextOrderNumber())->toBe(2)
        ->and($second->nextOrderNumber())->toBe(1);
});

it('records the initial status and every transition in the history', function () {
    $order = Order::factory()->create();

    $order->transitionTo(OrderStatus::Confirmed);

    expect($order->fresh()->status)->toBe(OrderStatus::Confirmed)
        ->and($order->statusHistories()->pluck('status')->all())
        ->toBe([OrderStatus::Pending, OrderStatus::Confirmed]);
});

it('rejects invalid transitions without changing the order', function () {
    $order = Order::factory()->create();

    expect(fn () => $order->transitionTo(OrderStatus::Completed))->toThrow(InvalidArgumentException::class);
    expect($order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($order->statusHistories()->count())->toBe(1);
});

it('checks the saved status when another screen already moved the order', function () {
    $order = Order::factory()->create();
    $stale = Order::findOrFail($order->id);
    $order->transitionTo(OrderStatus::Confirmed);

    expect(fn () => $stale->transitionTo(OrderStatus::Confirmed))->toThrow(InvalidArgumentException::class);
    expect($order->statusHistories()->count())->toBe(2);
});

it('keeps the sold name and price when the product changes', function () {
    $order = Order::factory()->create();
    $category = $order->store->categories()->create(['name' => 'Pizzas']);
    $product = $order->store->products()->create(['category_id' => $category->id, 'name' => 'Margherita', 'price_cents' => 4200]);
    $item = $order->items()->create([
        'product_id' => $product->id, 'product_name' => $product->name,
        'unit_price_cents' => $product->price_cents, 'quantity' => 1, 'total_cents' => 4200,
    ]);

    $product->update(['name' => 'Marguerita Especial', 'price_cents' => 5000]);

    expect($item->fresh())->product_name->toBe('Margherita')->unit_price_cents->toBe(4200);
});
