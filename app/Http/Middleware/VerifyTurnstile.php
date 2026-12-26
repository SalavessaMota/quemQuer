<?php

namespace App\Http\Middleware;

use App\Rules\Turnstile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

class VerifyTurnstile
{
    /**
     * Public form submissions that must pass the rate limit and Turnstile.
     *
     * @var list<string>
     */
    public const ROUTES = [
        'login.store',
        'register.store',
        'password.email',
        'password.update',
    ];

    public const LIMITER = 'public-forms';

    public function __construct(private readonly ThrottleRequests $throttle) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs(...self::ROUTES)) {
            return $next($request);
        }

        // Throttle first, so requests over the limit never reach Cloudflare.
        return $this->throttle->handle($request, function (Request $request) use ($next) {
            if (Turnstile::enabled()) {
                $request->validate(
                    [Turnstile::FIELD => ['bail', 'required', 'string', 'max:2048', new Turnstile]],
                    [
                        Turnstile::FIELD.'.required' => Turnstile::MESSAGE,
                        Turnstile::FIELD.'.string' => Turnstile::MESSAGE,
                        Turnstile::FIELD.'.max' => Turnstile::MESSAGE,
                    ],
                );
            }

            return $next($request);
        }, self::LIMITER);
    }
}
