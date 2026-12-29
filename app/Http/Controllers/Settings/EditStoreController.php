<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\CurrentStore;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class EditStoreController extends Controller
{
    public function __invoke(CurrentStore $currentStore): Response
    {
        $store = $currentStore->get();

        return Inertia::render('settings/Store', [
            'details' => $store?->only([
                'name', 'description', 'whatsapp', 'zip_code', 'street', 'number', 'neighborhood', 'city', 'state',
            ]),
            'appearance' => [
                'logo_url' => $store?->logo_path ? Storage::disk('public')->url($store->logo_path) : null,
                'cover_url' => $store?->cover_path ? Storage::disk('public')->url($store->cover_path) : null,
                'brand_color' => $store?->brand_color,
            ],
        ]);
    }
}
