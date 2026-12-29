<?php

declare(strict_types=1);

namespace App\Http\Controllers\Category;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoveRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;

class MoveCategoryController extends Controller
{
    public function __invoke(MoveRequest $request, Category $category): RedirectResponse
    {
        $category->move($request->validated('direction'));

        return back();
    }
}
