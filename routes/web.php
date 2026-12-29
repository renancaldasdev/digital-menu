<?php

declare(strict_types=1);

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OptionGroupController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Settings\BusinessHourController;
use App\Http\Controllers\Settings\StoreController;
use App\Http\Controllers\StoreStatusController;
use App\Models\Store;
use Database\Seeders\DemoStoreSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

// Before the landing page, which answers "/" on every other host.
Route::domain('{slug}.'.config('app.base_domain'))
    ->where(['slug' => '(?!(?:'.implode('|', Store::RESERVED_SLUGS).')\.)[^.]+'])
    ->middleware('store.host')
    ->group(function () {
        Route::get('/', [MenuController::class, 'index'])->name('menu');
        Route::get('products/{product}', [MenuController::class, 'product'])->whereUlid('product')->name('menu.product');
        Route::get('cart', [MenuController::class, 'cart'])->name('menu.cart');
        Route::get('checkout', [CheckoutController::class, 'create'])->name('menu.checkout');
        Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->name('menu.checkout.store');
        Route::get('orders/{order}', [CheckoutController::class, 'show'])->whereUlid('order')->name('menu.order');
    });

Route::get('/', function (Request $request): Response {
    $baseDomain = config('app.base_domain');
    // Keeps the current scheme and port, so the links also work in local dev.
    $appUrl = str_replace($request->getHost(), "app.{$baseDomain}", $request->getSchemeAndHttpHost());

    return Inertia::render('Landing', [
        'registerUrl' => $appUrl.route('register', absolute: false),
        'loginUrl' => $appUrl.route('login', absolute: false),
        'baseDomain' => $baseDomain,
        'demoUrl' => Store::where('slug', DemoStoreSeeder::SLUG)->exists()
            ? str_replace('://app.', '://'.DemoStoreSeeder::SLUG.'.', $appUrl)
            : null,
        // The seeder only sets the known password locally.
        'demoLogin' => app()->isLocal()
            ? ['email' => DemoStoreSeeder::EMAIL, 'password' => DemoStoreSeeder::LOCAL_PASSWORD]
            : null,
    ]);
})->name('home');

// Replaces Fortify's own route, which has no rate limit option for registration.
Route::post('register', [RegisteredUserController::class, 'store'])
    ->middleware(['guest', 'throttle:register'])
    ->name('register.store');

Route::middleware(['auth', 'verified', 'store.user'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::patch('orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::patch('store/status', StoreStatusController::class)->name('store.status');

    Route::get('catalog', CatalogController::class)->name('catalog');
    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::patch('categories/{category}/position', [CategoryController::class, 'move'])->name('categories.move');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::post('products', [ProductController::class, 'store'])->name('products.store');
    Route::patch('products/{product}', [ProductController::class, 'update'])->whereUlid('product')->name('products.update');
    Route::patch('products/{product}/availability', [ProductController::class, 'availability'])->name('products.availability');
    Route::patch('products/{product}/position', [ProductController::class, 'move'])->name('products.move');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->whereUlid('product')->name('products.destroy');

    Route::get('option-groups', [OptionGroupController::class, 'index'])->name('option-groups.index');
    Route::post('option-groups', [OptionGroupController::class, 'store'])->name('option-groups.store');
    Route::patch('option-groups/{optionGroup}', [OptionGroupController::class, 'update'])->name('option-groups.update');
    Route::patch('option-groups/{optionGroup}/position', [OptionGroupController::class, 'move'])->name('option-groups.move');
    Route::delete('option-groups/{optionGroup}', [OptionGroupController::class, 'destroy'])->name('option-groups.destroy');
    Route::patch('options/{option}/availability', [OptionGroupController::class, 'availability'])->name('options.availability');

    Route::get('delivery', [DeliveryController::class, 'edit'])->name('delivery.edit');
    Route::patch('delivery', [DeliveryController::class, 'update'])->name('delivery.update');
    Route::post('delivery/zones', [DeliveryController::class, 'storeZone'])->name('delivery.zones.store');
    Route::patch('delivery/zones/{zone}', [DeliveryController::class, 'updateZone'])->name('delivery.zones.update');
    Route::delete('delivery/zones/{zone}', [DeliveryController::class, 'destroyZone'])->name('delivery.zones.destroy');

    Route::get('settings/store', [StoreController::class, 'edit'])->name('store.edit');
    Route::patch('settings/store', [StoreController::class, 'update'])->name('store.update');
    Route::get('settings/hours', [BusinessHourController::class, 'edit'])->name('hours.edit');
    Route::patch('settings/hours', [BusinessHourController::class, 'update'])->name('hours.update');
    Route::patch('settings/store/appearance', [StoreController::class, 'updateAppearance'])->name('store.appearance');
});

require __DIR__.'/settings.php';
