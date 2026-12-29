<?php

declare(strict_types=1);

namespace App\Http\Controllers\OptionGroup;

use App\Http\Controllers\Controller;
use App\Http\Requests\MoveRequest;
use App\Models\OptionGroup;
use Illuminate\Http\RedirectResponse;

class MoveOptionGroupController extends Controller
{
    public function __invoke(MoveRequest $request, OptionGroup $optionGroup): RedirectResponse
    {
        $optionGroup->move($request->validated('direction'));

        return back();
    }
}
