<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

class Turnstile implements ValidationRule
{
    public const FIELD = 'cf-turnstile-response';

    public const MESSAGE = 'Por favor confirma que não és um robô.';

    /**
     * Protection is only on when both keys are configured.
     */
    public static function enabled(): bool
    {
        return filled(config('services.turnstile.site_key'))
            && filled(config('services.turnstile.secret_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }

        try {
            $verified = Http::asForm()
                ->timeout(5)
                ->post(config('services.turnstile.verify_url'), [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ])
                ->json('success', false);
        } catch (Throwable) {
            // Fail closed: an unreachable verifier must not let requests through.
            $verified = false;
        }

        if ($verified !== true) {
            $fail(self::MESSAGE);
        }
    }
}
