<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FulfillmentType;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\OrderItemOption;
use App\Models\Product;
use App\Models\Store;
use App\Support\Money;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    /**
     * The same order_id twice is the same order. In the demo store the order is returned complete, but nothing is saved.
     *
     * @param  array<string, mixed>  $data  validated by StoreOrderRequest
     */
    public function placeOrder(Store $store, array $data): Order
    {
        $existing = $store->orders()->where('public_id', $data['order_id'])->first();

        if ($existing !== null) {
            return $existing;
        }

        $isDelivery = $data['fulfillment_type'] === FulfillmentType::Delivery->value;
        $this->ensureStoreAccepts($store, $isDelivery);

        $items = $this->pricedItems($store, $data['items']);
        $zone = $isDelivery
            ? $store->deliveryZones()->active()->where('public_id', $data['delivery_zone_id'])->firstOrFail()
            : null;
        $subtotal = (int) $items->sum('attributes.total_cents');
        $total = $subtotal + ($zone->fee_cents ?? 0);

        if ($subtotal < $store->min_order_cents) {
            $this->fail('items', 'O pedido mínimo é '.Money::format($store->min_order_cents).'. Adicione mais itens.');
        }

        if ($total !== (int) $data['expected_total_cents']) {
            $this->fail('items', 'Os preços mudaram. Confira o novo total e envie de novo.');
        }

        if (isset($data['change_for_cents']) && $data['change_for_cents'] < $total) {
            $this->fail('change_for_cents', 'O troco precisa ser para um valor maior que o total.');
        }

        $create = fn (): Order => $this->createOrder($store, $data, $items, $zone, $subtotal, $total);

        if ($store->isDemo()) {
            return $this->simulate($create);
        }

        try {
            return $create();
        } catch (UniqueConstraintViolationException $exception) {
            // Two clicks at the same time: the other request saved this order.
            return $store->orders()->where('public_id', $data['order_id'])->first() ?? throw $exception;
        }
    }

    /**
     * Runs the real thing and undoes it, so the demo behaves like any store but saves nothing.
     *
     * @param  Closure(): Order  $create
     */
    private function simulate(Closure $create): Order
    {
        DB::beginTransaction();

        try {
            // Loaded now, because the items are gone after the rollback.
            return $create()->load('items.options');
        } finally {
            DB::rollBack();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, array{attributes: array{product_id: int, product_name: string, unit_price_cents: int, quantity: int, total_cents: int, notes: string|null}, options: list<array{option_id: int, group_name: string, option_name: string, price_cents: int}>}>  $items
     */
    private function createOrder(Store $store, array $data, Collection $items, ?DeliveryZone $zone, int $subtotal, int $total): Order
    {
        return DB::transaction(function () use ($store, $data, $items, $zone, $subtotal, $total): Order {
            // The phone is not verified, so an existing customer keeps the name. The order has its own copy.
            $customer = $store->customers()->firstOrCreate(
                ['phone' => $data['customer_phone']],
                ['name' => $data['customer_name']],
            );

            $order = $store->orders()->make([
                'customer_id' => $customer->id,
                'number' => $store->nextOrderNumber(),
                'fulfillment_type' => $data['fulfillment_type'],
                'payment_method' => $data['payment_method'],
                'change_for_cents' => $data['change_for_cents'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                // Street and number come in one field.
                'address_street' => $data['address'] ?? null,
                'address_complement' => $data['address_complement'] ?? null,
                'address_neighborhood' => $zone?->name,
                'delivery_zone_id' => $zone?->id,
                'subtotal_cents' => $subtotal,
                'delivery_fee_cents' => $zone->fee_cents ?? 0,
                'total_cents' => $total,
            ]);
            $order->forceFill(['public_id' => $data['order_id']])->save();

            $options = [];

            foreach ($items as $item) {
                $itemId = $order->items()->create($item['attributes'])->id;

                foreach ($item['options'] as $option) {
                    $options[] = ['order_item_id' => $itemId, ...$option];
                }
            }

            // One query for all: the store row stays locked until the end of this transaction.
            OrderItemOption::insert($options);

            return $order;
        });
    }

    private function ensureStoreAccepts(Store $store, bool $isDelivery): void
    {
        if (! $store->isOpenNow()) {
            $this->fail('items', 'Loja fechada agora. Seu carrinho continua salvo.');
        }

        if (! ($isDelivery ? $store->accepts_delivery : $store->accepts_pickup)) {
            $this->fail('fulfillment_type', 'A loja não aceita mais esta opção. Escolha outra.');
        }
    }

    /**
     * Rebuilds every item from the current catalog. Nothing about names or prices comes from the browser.
     *
     * @param  list<array{product_id: string, option_ids: list<string>, quantity: int, notes?: string|null}>  $items
     * @return Collection<int, array{attributes: array{product_id: int, product_name: string, unit_price_cents: int, quantity: int, total_cents: int, notes: string|null}, options: list<array{option_id: int, group_name: string, option_name: string, price_cents: int}>}>
     */
    private function pricedItems(Store $store, array $items): Collection
    {
        $products = $store->productsOnSale()
            ->whereIn('public_id', array_column($items, 'product_id'))
            ->get()
            ->filter(fn (Product $product) => $product->canBeOrdered())
            ->keyBy('public_id');

        return collect($items)->map(function (array $item) use ($products): array {
            $product = $products->get($item['product_id']);
            $options = $product ? $this->chosenOptions($product, $item['option_ids']) : null;

            if ($product === null || $options === null) {
                $this->fail('items', 'Um item saiu do cardápio ou mudou de opções. Volte ao carrinho e confira.');
            }

            $quantity = (int) $item['quantity'];

            return [
                'attributes' => [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price_cents' => $product->price_cents,
                    'quantity' => $quantity,
                    'total_cents' => ($product->price_cents + array_sum(array_column($options, 'price_cents'))) * $quantity,
                    'notes' => $item['notes'] ?? null,
                ],
                'options' => $options,
            ];
        });
    }

    /**
     * @param  list<string>  $optionIds
     * @return list<array{option_id: int, group_name: string, option_name: string, price_cents: int}>|null null when the choice breaks the limits of a group
     */
    private function chosenOptions(Product $product, array $optionIds): ?array
    {
        $chosen = [];

        foreach ($product->optionGroups as $group) {
            $options = $group->options->whereIn('public_id', $optionIds);

            if ($options->count() < $group->min_select || $options->count() > $group->max_select) {
                return null;
            }

            foreach ($options as $option) {
                $chosen[] = [
                    'option_id' => $option->id,
                    'group_name' => $group->name,
                    'option_name' => $option->name,
                    'price_cents' => $option->price_cents,
                ];
            }
        }

        // Different when an option is repeated, paused or from another product.
        return count($chosen) === count($optionIds) ? $chosen : null;
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
