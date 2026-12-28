<?php

namespace App\Providers;

use App\Http\Middleware\VerifyTurnstile;
use App\Models\Interest;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureTrustedProxies();

        // Ids are numbers that fit the column, so anything else is a 404 on every database.
        foreach (['item', 'interest', 'report', 'photo', 'user'] as $parameter) {
            Route::pattern($parameter, '[0-9]{1,18}');
        }
        $this->configureRateLimiting();
        $this->configureModeration();
    }

    /**
     * Behind a load balancer or CDN the visitor's address and HTTPS come in forwarded headers.
     * They are only believed from the proxies listed in TRUSTED_PROXIES.
     */
    protected function configureTrustedProxies(): void
    {
        $proxies = config('app.trusted_proxies');

        if (filled($proxies)) {
            TrustProxies::at($proxies === '*' ? '*' : array_map(trim(...), explode(',', $proxies)));

            // The forwarded host is left out: links in emails must never follow a header a visitor can send.
            TrustProxies::withHeaders(
                Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_AWS_ELB,
            );
        }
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

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Limit submissions of the public auth forms, per form and IP address.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for(VerifyTurnstile::LIMITER, fn (Request $request): Limit => Limit::perMinute(6)
            ->by($request->route()?->getName().'|'.$request->ip()));
    }

    /**
     * Who may moderate, and short names for what can be reported.
     */
    protected function configureModeration(): void
    {
        Gate::define('moderate', fn (User $user): bool => $user->is_admin);

        Relation::morphMap(['item' => Item::class, 'user' => User::class, 'interest' => Interest::class]);
    }
}
