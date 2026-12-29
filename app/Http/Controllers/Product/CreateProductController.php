<?php

declare(strict_types=1);

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\RedirectResponse;

class CreateProductController extends Controller
{
    public function __invoke(ProductRequest $request, ProductService $products): RedirectResponse
    {
        $products->save(new Product, $request->validated());

        return back();
    }
}
