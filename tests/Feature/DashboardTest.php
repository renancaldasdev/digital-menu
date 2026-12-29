<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs(Store::factory()->create()->owner);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_users_without_a_store_cannot_visit_the_dashboard()
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('dashboard'))->assertForbidden();
    }

    public function test_dashboard_lists_open_and_completed_today_orders_of_the_users_store_by_status()
    {
        $store = Store::factory()->create();
        $pending = Order::factory()->for($store)->create();
        $confirmed = Order::factory()->for($store)->create(['status' => OrderStatus::Confirmed]);
        $preparing = Order::factory()->for($store)->create(['status' => OrderStatus::Preparing]);
        $onTheWay = Order::factory()->for($store)->create(['status' => OrderStatus::OutForDelivery]);
        $completedToday = Order::factory()->for($store)->create(['status' => OrderStatus::Completed]);
        $completedBefore = Order::factory()->for($store)->create(['status' => OrderStatus::Completed]);
        $completedBefore->statusHistories()->update(['created_at' => now()->subDay()]);
        Order::factory()->for($store)->create(['status' => OrderStatus::Cancelled]);
        Order::factory()->create();

        $this->actingAs($store->owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('columns.0.orders', fn ($orders) => $orders->pluck('public_id')->all() === [$pending->public_id])
            ->where('columns.1.orders', fn ($orders) => $orders->pluck('public_id')->all() === [$confirmed->public_id, $preparing->public_id])
            ->where('columns.2.orders', fn ($orders) => $orders->pluck('public_id')->all() === [$onTheWay->public_id])
            ->where('columns.3.orders', fn ($orders) => $orders->pluck('public_id')->all() === [$completedToday->public_id])
            ->where('isOpen', true)
            ->where('columns.0.orders.0.total', 'R$ 42,00')
        );
    }

    public function test_dashboard_shows_what_the_store_needs_to_deliver_and_charge()
    {
        $order = Order::factory()->create([
            'customer_name' => 'Ana Souza', 'customer_phone' => '11912345678',
            'address_street' => 'Rua das Flores, 120', 'address_complement' => 'Apto 3', 'address_neighborhood' => 'Centro',
            'change_for_cents' => 10000,
        ]);
        $order->items()->create([
            'product_name' => 'Margherita', 'unit_price_cents' => 4200, 'quantity' => 1, 'total_cents' => 4200, 'notes' => 'sem cebola',
        ]);

        $this->actingAs($order->store->owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('columns.0.orders.0.items.0', '1× Margherita · Obs.: sem cebola')
            ->where('columns.0.orders.0.details', [
                'Ana Souza · 11912345678',
                'Rua das Flores, 120, Apto 3, Centro',
                'Dinheiro · troco para R$ 100,00',
            ])
        );
    }
}
