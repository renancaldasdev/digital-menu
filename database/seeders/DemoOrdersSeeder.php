<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Fake orders for the demo store, so the orders board is not empty in local dev. */
class DemoOrdersSeeder extends Seeder
{
    /** @var list<array{int, string, ?string, list<OrderStatus>, list<array{string, int, list<string>}>}> [minutes ago, customer, neighborhood (null = pickup), status path, items as [product, quantity, options]] */
    private const ORDERS = [
        [52, 'Ana Souza', 'Centro', [OrderStatus::Confirmed, OrderStatus::Preparing, OrderStatus::OutForDelivery], [['Portuguesa', 1, ['Grande (8 fatias)']], ['Refrigerante lata', 2, ['Guaraná']]]],
        [31, 'Bruno Lima', null, [OrderStatus::Confirmed, OrderStatus::Preparing], [['Lasanha à bolonhesa', 2, ['Parmesão']]]],
        [18, 'Carla Dias', 'Jardim América', [OrderStatus::Confirmed], [['Quatro Queijos', 1, ['Média (6 fatias)', 'Catupiry']], ['Pudim de leite', 1, []]]],
        [6, 'Diego Alves', 'Vila Nova', [], [['Margherita', 1, ['Média (6 fatias)']], ['Calabresa', 1, ['Média (6 fatias)', 'Cheddar']]]],
        [1, 'Elisa Rocha', null, [], [['Nhoque ao sugo', 1, []], ['Suco de laranja', 1, []]]],
    ];

    public function run(): void
    {
        $store = Store::where('slug', DemoStoreSeeder::SLUG)->first();

        // The demo store is public in production: never put fake orders there.
        if (! app()->isLocal() || $store === null || $store->orders()->exists()) {
            return;
        }

        DB::transaction(function () use ($store): void {
            foreach (self::ORDERS as [$minutesAgo, $customer, $neighborhood, $statuses, $items]) {
                $this->createOrder($store, $minutesAgo, $customer, $neighborhood, $statuses, $items);
            }
        });
    }

    /**
     * @param  list<OrderStatus>  $statuses
     * @param  list<array{string, int, list<string>}>  $items
     */
    private function createOrder(Store $store, int $minutesAgo, string $customer, ?string $neighborhood, array $statuses, array $items): void
    {
        $deliveryFee = $neighborhood === null ? 0 : 600;

        $order = $store->orders()->create([
            'number' => $store->nextOrderNumber(),
            'fulfillment_type' => $neighborhood === null ? FulfillmentType::Pickup : FulfillmentType::Delivery,
            'payment_method' => PaymentMethod::Cash,
            'customer_name' => $customer,
            'customer_phone' => '11900000000',
            'address_street' => $neighborhood === null ? null : 'Rua de Exemplo',
            'address_number' => $neighborhood === null ? null : '100',
            'address_neighborhood' => $neighborhood,
            'subtotal_cents' => 0,
            'delivery_fee_cents' => $deliveryFee,
            'total_cents' => 0,
        ]);

        foreach ($items as [$productName, $quantity, $optionNames]) {
            $product = $store->products()->where('name', $productName)->firstOrFail();
            $options = $product->optionGroups()->with('options')->get()
                ->flatMap(fn ($group) => $group->options->whereIn('name', $optionNames)->map(fn ($option) => [
                    'option_id' => $option->id, 'group_name' => $group->name,
                    'option_name' => $option->name, 'price_cents' => $option->price_cents,
                ]));

            $order->items()->create([
                'product_id' => $product->id, 'product_name' => $product->name,
                'unit_price_cents' => $product->price_cents, 'quantity' => $quantity,
                'total_cents' => ($product->price_cents + $options->sum('price_cents')) * $quantity,
            ])->options()->createMany($options);
        }

        $subtotal = (int) $order->items()->sum('total_cents');
        $order->forceFill([
            'subtotal_cents' => $subtotal,
            'total_cents' => $subtotal + $deliveryFee,
            'created_at' => now()->subMinutes($minutesAgo),
        ])->save();

        foreach ($statuses as $status) {
            $order->transitionTo($status);
        }
    }
}
