<?php

declare(strict_types=1);

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoveRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

class MoveProductController extends Controller
{
    public function __invoke(MoveRequest $request, Product $product): RedirectResponse
    {
        $product->move($request->validated('direction'));

        return back();
    }
}
