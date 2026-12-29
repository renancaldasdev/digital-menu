<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Support\CurrentStore;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/** Orders board of the merchant. The store.user middleware limits every query to their store. */
class DashboardController extends Controller
{
    public function __invoke(CurrentStore $currentStore): Response
    {
        $orders = Order::query()
            ->where(fn (Builder $query) => $query
                ->whereNotIn('status', [OrderStatus::Completed, OrderStatus::Cancelled])
                ->orWhere(fn (Builder $query) => $query
                    ->where('status', OrderStatus::Completed)
                    ->whereHas('statusHistories', fn (Builder $history) => $history
                        ->where('status', OrderStatus::Completed)
                        ->where('created_at', '>=', today()))))
            ->with('items.options')
            ->oldest()
            ->orderBy('id')
            ->get();

        $columns = [
            'Novos' => [OrderStatus::Pending],
            // Confirmed orders share this column; their chip tells them apart.
            'Em preparo' => [OrderStatus::Confirmed, OrderStatus::Preparing],
            'Saiu para entrega' => [OrderStatus::OutForDelivery],
            'Concluídos hoje' => [OrderStatus::Completed],
        ];

        return Inertia::render('Dashboard', [
            'today' => now()->isoFormat('D [de] MMMM'),
            'isOpen' => (bool) $currentStore->get()?->isOpenNow(),
            'columns' => collect($columns)->map(fn (array $statuses, string $title) => [
                'title' => $title,
                'orders' => $orders
                    ->filter(fn (Order $order) => in_array($order->status, $statuses, true))
                    ->map($this->card(...))
                    ->values(),
            ])->values(),
        ]);
    }

    /** @return array<string, mixed> */
    private function card(Order $order): array
    {
        return [
            'public_id' => $order->public_id,
            'number' => $order->number,
            'status' => $order->status->label(),
            'status_variant' => $order->status->chipVariant(),
            'meta' => collect([
                $order->created_at?->diffForHumans(),
                $order->fulfillment_type->label(),
                $order->address_neighborhood,
            ])->filter()->join(' · '),
            'items' => $order->items->map(fn (OrderItem $item) => $item->summary().($item->notes ? " · Obs.: {$item->notes}" : '')),
            // What the store needs to contact the customer, deliver and charge.
            'details' => collect([
                "{$order->customer_name} · {$order->customer_phone}",
                collect([$order->address_street, $order->address_number, $order->address_complement, $order->address_neighborhood])
                    ->filter()->join(', '),
                $order->payment_method->label()
                    .($order->change_for_cents ? ' · troco para '.Money::format($order->change_for_cents) : ''),
            ])->filter()->values(),
            'total' => Money::format($order->total_cents),
            'action' => $this->action($order),
            'cancel_label' => match (true) {
                ! $order->status->canTransitionTo(OrderStatus::Cancelled) => null,
                $order->status === OrderStatus::Pending => 'Recusar pedido',
                default => 'Cancelar pedido',
            },
        ];
    }

    /** @return array{status: string, label: string}|null */
    private function action(Order $order): ?array
    {
        $next = $order->nextStatus();

        return $next === null ? null : [
            'status' => $next->value,
            'label' => match ($next) {
                OrderStatus::Confirmed => 'Aceitar',
                OrderStatus::Preparing => 'Iniciar preparo',
                OrderStatus::Completed => 'Concluir',
                default => $next->label(),
            },
        ];
    }
}
