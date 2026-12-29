<?php

declare(strict_types=1);

namespace App\Http\Controllers\OptionGroup;

use App\Http\Controllers\Controller;
use App\Http\Requests\OptionGroupRequest;
use App\Models\OptionGroup;
use App\Services\OptionGroupService;
use Illuminate\Http\RedirectResponse;

class UpdateOptionGroupController extends Controller
{
    public function __invoke(OptionGroupRequest $request, OptionGroup $optionGroup, OptionGroupService $groups): RedirectResponse
    {
        $groups->save($optionGroup, $request->validated());

        return back();
    }
}
