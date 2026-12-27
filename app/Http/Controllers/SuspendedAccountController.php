<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SuspendedAccountController extends Controller
{
    /**
     * The only page a suspended account can use: it explains why and still
     * lets the person download their data, delete the account or sign out.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->isSuspended()) {
            return to_route('home');
        }

        return Inertia::render('auth/Suspended', [
            'reason' => $request->user()->suspension_reason,
            'contactEmail' => config('legal.operator.email'),
        ]);
    }
}
