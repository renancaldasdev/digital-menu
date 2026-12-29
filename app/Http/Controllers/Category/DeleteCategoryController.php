<?php

declare(strict_types=1);

namespace App\Http\Controllers\Category;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DeleteCategoryController extends Controller
{
    public function __invoke(Category $category, CategoryService $categories): RedirectResponse
    {
        if (! $categories->delete($category)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Mova ou exclua os produtos desta categoria antes de excluir.']);
        }

        return back();
    }
}
