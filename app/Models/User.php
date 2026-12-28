<?php

namespace App\Models;

use App\Enums\MessageKind;
use App\Enums\RatingOutcome;
use App\Support\ConversationArchive;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property bool $email_notifications
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $terms_accepted_at
 * @property string|null $terms_version
 * @property string $password
 * @property bool $is_admin
 * @property Carbon|null $suspended_at
 * @property string|null $suspension_reason
 * @property Carbon|null $review_until
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'email_notifications', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'suspension_reason', 'review_until'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * A new account is never a moderator; set here so the value exists before a reload.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_admin' => false,
        'email_notifications' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'is_admin' => 'boolean',
            'email_notifications' => 'boolean',
            'suspended_at' => 'datetime',
            'review_until' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    /**
     * @return HasMany<Interest, $this>
     */
    public function interests(): HasMany
    {
        return $this->hasMany(Interest::class);
    }

    /**
     * Have the account's new donations reviewed for a while, after a removal.
     */
    public function placeUnderReview(): void
    {
        $this->forceFill(['review_until' => now()->addDays((int) config('moderation.review_after_removal_days'))])->save();
    }

    public function isUnderReview(): bool
    {
        return $this->review_until !== null && $this->review_until->isFuture();
    }

    protected static function booted(): void
    {
        // Deleting an account must not erase a conversation someone reported.
        static::deleting(fn (User $user) => ConversationArchive::keepReported(
            Interest::query()->where(fn (Builder $query) => $query
                ->where('user_id', $user->id)
                ->orWhereRelation('item', 'user_id', $user->id)),
        ));

        // A number that was shared in a conversation is forgotten there as soon as it leaves the profile.
        static::updated(function (User $user): void {
            if ($user->wasChanged('phone')) {
                Message::query()->where('user_id', $user->id)->where('kind', MessageKind::Phone)->update(['body' => null]);
            }
        });
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * People this user does not want any contact with.
     *
     * @return BelongsToMany<User, $this>
     */
    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'blocks', 'user_id', 'blocked_id')->withPivot('created_at');
    }

    /**
     * Ids of everyone this user blocked or was blocked by: a block cuts contact both ways.
     *
     * @return list<int>
     */
    public function blockedIds(): array
    {
        $rows = DB::table('blocks')->where('user_id', $this->id)->orWhere('blocked_id', $this->id)->get(['user_id', 'blocked_id']);

        $ids = $rows->flatMap(fn (object $row): array => [(int) $row->user_id, (int) $row->blocked_id])
            ->reject(fn (int $id): bool => $id === $this->id)->unique()->all();

        return array_values($ids);
    }

    public function hasBlockWith(User $other): bool
    {
        return in_array($other->id, $this->blockedIds(), true);
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratingsReceived(): HasMany
    {
        return $this->hasMany(Rating::class, 'rated_id');
    }

    /**
     * How past handovers with this person went, as others rated them.
     *
     * @return array{good: int, no_show: int}
     */
    public function reputation(): array
    {
        return self::reputations([$this->id])[$this->id];
    }

    /**
     * Reputation of several people in one query. It counts people, not handovers: each person
     * who rated adds at most one to each total. Ratings from suspended accounts do not count.
     *
     * @param  array<int>  $ids
     * @return array<int, array{good: int, no_show: int}>
     */
    public static function reputations(array $ids): array
    {
        $rows = DB::table('ratings')
            ->join('users as raters', 'raters.id', '=', 'ratings.user_id')
            ->whereNull('raters.suspended_at')
            ->whereIn('ratings.rated_id', $ids)
            ->groupBy('ratings.rated_id', 'ratings.outcome')
            ->selectRaw('ratings.rated_id, ratings.outcome, count(distinct ratings.user_id) as total')
            ->get();

        $count = fn (int $id, RatingOutcome $outcome): int => (int) ($rows
            ->first(fn (object $row): bool => (int) $row->rated_id === $id && $row->outcome === $outcome->value)->total ?? 0);

        $result = [];

        foreach ($ids as $id) {
            $result[$id] = ['good' => $count($id, RatingOutcome::Good), 'no_show' => $count($id, RatingOutcome::NoShow)];
        }

        return $result;
    }

    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }
}
