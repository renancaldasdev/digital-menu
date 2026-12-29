<?php

declare(strict_types=1);

namespace App\Http\Controllers\Order;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use InvalidArgumentException;

class UpdateOrderStatusController extends Controller
{
    public function __invoke(UpdateOrderStatusRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        try {
            $changed = $orders->changeStatus($order, OrderStatus::from($request->validated('status')), $request->validated('reason'));

            if ($changed && $order->status === OrderStatus::Cancelled) {
                Inertia::flash('toast', ['type' => 'success', 'message' => "Pedido #{$order->number} cancelado."]);
            }
        } catch (InvalidArgumentException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "O pedido #{$order->number} já mudou de etapa. Confira a lista atualizada."]);
        }

        return back();
    }
}
