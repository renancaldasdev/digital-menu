<?php

declare(strict_types=1);

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;

class UpdateProductController extends Controller
{
    public function __invoke(ProductRequest $request, Product $product, ProductService $products): RedirectResponse
    {
        $products->save($product, $request->validated());

        return back();
    }
}
