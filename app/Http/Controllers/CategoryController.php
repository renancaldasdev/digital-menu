<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validated($request));

        return back();
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request));

        return back();
    }

    public function move(Request $request, Category $category): RedirectResponse
    {
        $category->move($request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Mova ou exclua os produtos desta categoria antes de excluir.']);

            return back();
        }

        // Deleted products still point to the category. Past orders keep their own copy of the names and prices.
        $deleted = $category->products()->onlyTrashed()->get();

        DB::transaction(function () use ($category, $deleted) {
            $deleted->each->forceDelete();
            $category->delete();
        });

        Storage::disk('public')->delete($deleted->pluck('image_path')->filter()->all());

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
