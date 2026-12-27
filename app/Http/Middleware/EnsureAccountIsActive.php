<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * What a suspended account may still do: see why, take its data and photos, delete itself, sign out.
     *
     * @var list<string>
     */
    public const ALLOWED_ROUTES = ['account.suspended', 'profile.data', 'profile.destroy', 'items.photos.show', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isSuspended() || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        // 303 so a PATCH or DELETE is not replayed against the page.
        return to_route('account.suspended', status: 303);
    }
}
