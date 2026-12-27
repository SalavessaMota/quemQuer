<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Only a hash of the address is kept, enough to recognise it and nothing more.
 *
 * @property int $id
 * @property string $email_hash
 */
#[Fillable(['email_hash'])]
class BlockedEmail extends Model
{
    public const UPDATED_AT = null;

    public static function block(string $email): void
    {
        self::query()->firstOrCreate(['email_hash' => self::hash($email)]);
    }

    public static function unblock(string $email): bool
    {
        return self::query()->where('email_hash', self::hash($email))->delete() > 0;
    }

    public static function isBlocked(string $email): bool
    {
        return self::query()->where('email_hash', self::hash($email))->exists();
    }

    private static function hash(string $email): string
    {
        return hash_hmac('sha256', Str::lower(trim($email)), (string) config('moderation.blocked_email_key'));
    }
}
