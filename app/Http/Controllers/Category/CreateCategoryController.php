<?php

declare(strict_types=1);

namespace App\Http\Controllers\Category;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;

class CreateCategoryController extends Controller
{
    public function __invoke(CategoryRequest $request): RedirectResponse
    {
        Category::create($request->validated());

        return back();
    }
}
