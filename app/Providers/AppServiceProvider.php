<?php

namespace App\Providers;

use App\Http\Middleware\VerifyTurnstile;
use App\Models\Item;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->configureRateLimiting();
        $this->configureModeration();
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

        Relation::morphMap(['item' => Item::class, 'user' => User::class]);
    }
}
