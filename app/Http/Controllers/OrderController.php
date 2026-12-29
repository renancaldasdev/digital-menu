<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use InvalidArgumentException;

class OrderController extends Controller
{
    /** Moves the order one step or cancels it. The request names the step, so a stale screen or a second click cannot skip one. */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'reason' => ['required_if:status,cancelled', 'nullable', 'string', 'max:255'],
        ], [
            'reason.required_if' => 'Informe o motivo.',
            'reason.max' => 'Use até 255 caracteres.',
        ]);
        $status = $request->enum('status', OrderStatus::class);

        if ($status === $order->status) {
            return back();
        }

        try {
            throw_unless(in_array($status, [$order->nextStatus(), OrderStatus::Cancelled], true), InvalidArgumentException::class);
            $order->transitionTo($status, $status === OrderStatus::Cancelled ? $request->string('reason')->toString() : null);

            if ($status === OrderStatus::Cancelled) {
                Inertia::flash('toast', ['type' => 'success', 'message' => "Pedido #{$order->number} cancelado."]);
            }
        } catch (InvalidArgumentException) {
            Inertia::flash('toast', ['type' => 'error', 'message' => "O pedido #{$order->number} já mudou de etapa. Confira a lista atualizada."]);
        }

        return back();
    }
}
