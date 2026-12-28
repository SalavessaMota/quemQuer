<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LegalController extends Controller
{
    /**
     * Lifetime of Laravel's "remember me" cookie, in days.
     */
    public const REMEMBER_DAYS = 400;

    public function terms(): Response
    {
        return Inertia::render('legal/Terms', $this->props(config('legal.terms_version')));
    }

    public function privacy(): Response
    {
        return Inertia::render('legal/Privacy', [
            ...$this->props(config('legal.privacy_updated')),
            'sessionCookie' => config('session.cookie'),
            'sessionMinutes' => (int) config('session.lifetime'),
            'rememberCookie' => Auth::guard('web')->getRecallerName(),
            'rememberDays' => self::REMEMBER_DAYS,
            'transcriptDays' => (int) config('moderation.transcript_days'),
            'keepAcceptedDays' => (int) config('moderation.keep_accepted_days'),
        ]);
    }

    public function rules(): Response
    {
        return Inertia::render('legal/Rules', [
            ...$this->props(config('legal.terms_version')),
            'prohibitedItems' => config('legal.prohibited_items'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function props(string $date): array
    {
        return [
            'operator' => config('legal.operator'),
            'draft' => config('legal.draft'),
            'updated' => Carbon::parse($date)->translatedFormat('j \d\e F \d\e Y'),
            'minimumAge' => config('legal.minimum_age'),
        ];
    }
}
