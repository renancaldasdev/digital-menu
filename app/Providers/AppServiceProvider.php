<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\CurrentStore;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentStore::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)
            ->by($request->getHost().'|'.$request->ip())
            ->response(fn (Request $request, array $headers) => throw ValidationException::withMessages([
                'items' => "Muitas tentativas. Tente de novo em {$headers['Retry-After']} segundos.",
            ])->status(429)));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => Password::min(8)->mixedCase()->numbers()->symbols());
    }
}
