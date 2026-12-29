<?php

declare(strict_types=1);

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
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
});

require __DIR__.'/settings.php';
