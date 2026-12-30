<?php

declare(strict_types=1);

namespace App\Http\Controllers\Order;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;

/** Orders waiting for an answer, for the sound alert. The store.user middleware limits the query to the user's store. */
class CountPendingOrdersController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(['count' => Order::where('status', OrderStatus::Pending)->count()]);
    }
}
