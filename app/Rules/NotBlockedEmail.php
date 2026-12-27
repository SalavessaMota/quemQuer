<?php

namespace App\Rules;

use App\Models\BlockedEmail;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NotBlockedEmail implements ValidationRule
{
    /**
     * Addresses of suspended accounts that were deleted cannot be used again.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && BlockedEmail::isBlocked($value)) {
            $fail('Não é possível usar este endereço de email.');
        }
    }
}
