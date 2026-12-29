<?php

declare(strict_types=1);

namespace App\Http\Controllers\OptionGroup;

use App\Http\Controllers\Controller;
use App\Models\OptionGroup;
use App\Services\OptionGroupService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DeleteOptionGroupController extends Controller
{
    public function __invoke(OptionGroup $optionGroup, OptionGroupService $groups): RedirectResponse
    {
        if (! $groups->delete($optionGroup)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Desmarque os produtos que usam este grupo antes de excluir.']);
        }

        return back();
    }
}
