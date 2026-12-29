<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'number' => fn (array $attributes) => Store::whereKey($attributes['store_id'])->firstOrFail()->nextOrderNumber(),
            'fulfillment_type' => FulfillmentType::Pickup,
            'payment_method' => PaymentMethod::Cash,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('119########'),
            'subtotal_cents' => 4200,
            'total_cents' => 4200,
        ];
    }
}
