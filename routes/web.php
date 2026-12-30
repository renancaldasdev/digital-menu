<?php

declare(strict_types=1);

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\Category\CreateCategoryController;
use App\Http\Controllers\Category\DeleteCategoryController;
use App\Http\Controllers\Category\MoveCategoryController;
use App\Http\Controllers\Category\UpdateCategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Delivery\CreateDeliveryZoneController;
use App\Http\Controllers\Delivery\DeleteDeliveryZoneController;
use App\Http\Controllers\Delivery\EditDeliveryController;
use App\Http\Controllers\Delivery\UpdateDeliveryController;
use App\Http\Controllers\Delivery\UpdateDeliveryZoneController;
use App\Http\Controllers\OptionGroup\CreateOptionGroupController;
use App\Http\Controllers\OptionGroup\DeleteOptionGroupController;
use App\Http\Controllers\OptionGroup\ListOptionGroupsController;
use App\Http\Controllers\OptionGroup\MoveOptionGroupController;
use App\Http\Controllers\OptionGroup\UpdateOptionAvailabilityController;
use App\Http\Controllers\OptionGroup\UpdateOptionGroupController;
use App\Http\Controllers\Order\CountPendingOrdersController;
use App\Http\Controllers\Order\UpdateOrderStatusController;
use App\Http\Controllers\Product\CreateProductController;
use App\Http\Controllers\Product\DeleteProductController;
use App\Http\Controllers\Product\MoveProductController;
use App\Http\Controllers\Product\UpdateProductAvailabilityController;
use App\Http\Controllers\Product\UpdateProductController;
use App\Http\Controllers\Settings\EditBusinessHoursController;
use App\Http\Controllers\Settings\EditStoreController;
use App\Http\Controllers\Settings\UpdateBusinessHoursController;
use App\Http\Controllers\Settings\UpdateStoreAppearanceController;
use App\Http\Controllers\Settings\UpdateStoreController;
use App\Http\Controllers\Storefront\PlaceOrderController;
use App\Http\Controllers\Storefront\ShowCartController;
use App\Http\Controllers\Storefront\ShowCheckoutController;
use App\Http\Controllers\Storefront\ShowMenuController;
use App\Http\Controllers\Storefront\ShowOrderController;
use App\Http\Controllers\Storefront\ShowProductController;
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
        Route::get('/', ShowMenuController::class)->name('menu');
        Route::get('products/{product}', ShowProductController::class)->whereUlid('product')->name('menu.product');
        Route::get('cart', ShowCartController::class)->name('menu.cart');
        Route::get('checkout', ShowCheckoutController::class)->name('menu.checkout');
        Route::post('checkout', PlaceOrderController::class)->middleware('throttle:checkout')->name('menu.checkout.store');
        Route::get('orders/{order}', ShowOrderController::class)->whereUlid('order')->name('menu.order');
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
    Route::get('orders/pending', CountPendingOrdersController::class)->name('orders.pending');
    Route::patch('orders/{order}', UpdateOrderStatusController::class)->name('orders.update');
    Route::patch('store/status', StoreStatusController::class)->name('store.status');

    Route::get('catalog', CatalogController::class)->name('catalog');
    Route::post('categories', CreateCategoryController::class)->name('categories.store');
    Route::patch('categories/{category}', UpdateCategoryController::class)->name('categories.update');
    Route::patch('categories/{category}/position', MoveCategoryController::class)->name('categories.move');
    Route::delete('categories/{category}', DeleteCategoryController::class)->name('categories.destroy');
    Route::post('products', CreateProductController::class)->name('products.store');
    Route::patch('products/{product}', UpdateProductController::class)->whereUlid('product')->name('products.update');
    Route::patch('products/{product}/availability', UpdateProductAvailabilityController::class)->name('products.availability');
    Route::patch('products/{product}/position', MoveProductController::class)->name('products.move');
    Route::delete('products/{product}', DeleteProductController::class)->whereUlid('product')->name('products.destroy');

    Route::get('option-groups', ListOptionGroupsController::class)->name('option-groups.index');
    Route::post('option-groups', CreateOptionGroupController::class)->name('option-groups.store');
    Route::patch('option-groups/{optionGroup}', UpdateOptionGroupController::class)->name('option-groups.update');
    Route::patch('option-groups/{optionGroup}/position', MoveOptionGroupController::class)->name('option-groups.move');
    Route::delete('option-groups/{optionGroup}', DeleteOptionGroupController::class)->name('option-groups.destroy');
    Route::patch('options/{option}/availability', UpdateOptionAvailabilityController::class)->name('options.availability');

    Route::get('delivery', EditDeliveryController::class)->name('delivery.edit');
    Route::patch('delivery', UpdateDeliveryController::class)->name('delivery.update');
    Route::post('delivery/zones', CreateDeliveryZoneController::class)->name('delivery.zones.store');
    Route::patch('delivery/zones/{zone}', UpdateDeliveryZoneController::class)->name('delivery.zones.update');
    Route::delete('delivery/zones/{zone}', DeleteDeliveryZoneController::class)->name('delivery.zones.destroy');

    Route::get('settings/store', EditStoreController::class)->name('store.edit');
    Route::patch('settings/store', UpdateStoreController::class)->name('store.update');
    Route::get('settings/hours', EditBusinessHoursController::class)->name('hours.edit');
    Route::patch('settings/hours', UpdateBusinessHoursController::class)->name('hours.update');
    Route::patch('settings/store/appearance', UpdateStoreAppearanceController::class)->name('store.appearance');
});

require __DIR__.'/settings.php';
