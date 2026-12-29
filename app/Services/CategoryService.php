<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CategoryService
{
    /** False when the category still has products. */
    public function delete(Category $category): bool
    {
        if ($category->products()->exists()) {
            return false;
        }

        // Deleted products still point to the category. Past orders keep their own copy of the names and prices.
        $deleted = $category->products()->onlyTrashed()->get();

        DB::transaction(function () use ($category, $deleted) {
            $deleted->each->forceDelete();
            $category->delete();
        });

        Storage::disk('public')->delete($deleted->pluck('image_path')->filter()->all());

        return true;
    }
}
