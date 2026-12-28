<?php

namespace App\Models;

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Enums\ReviewStatus;
use Database\Factories\InterestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $item_id
 * @property int $user_id
 * @property string|null $message
 * @property InterestStatus $status
 * @property Carbon|null $responded_at
 * @property Carbon $created_at
 */
#[Fillable(['user_id', 'message', 'status', 'responded_at'])]
class Interest extends Model
{
    /** @use HasFactory<InterestFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => InterestStatus::class,
            'responded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Item, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Rating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * @return HasOne<Message, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * Whether the user is the donor or the person who asked.
     */
    public function involves(User $user): bool
    {
        return $this->user_id === $user->id || $this->item->isOwnedBy($user);
    }

    public function otherParty(User $user): User
    {
        return $this->user_id === $user->id ? $this->item->user : $this->user;
    }

    /**
     * The two sides talk once the request is accepted. The conversation disappears with a block,
     * with the removal of the donation and with the suspension of the other account.
     *
     * @param  list<int>|null  $cutOff  the user's blocks, when already loaded for a list of requests
     */
    public function conversationVisibleTo(User $user, ?array $cutOff = null): bool
    {
        return $this->status === InterestStatus::Accepted
            && $this->involves($user)
            && $this->item->review_status !== ReviewStatus::Removed
            && ! $this->otherParty($user)->isSuspended()
            && ! in_array($this->otherParty($user)->id, $cutOff ?? $user->blockedIds(), true);
    }

    /**
     * Nothing more is written once the item was handed over; what was said stays readable.
     */
    public function conversationOpen(): bool
    {
        return $this->item->status !== ItemStatus::Donated;
    }

    /**
     * Requests made on items donated by the given user.
     *
     * @param  Builder<Interest>  $query
     */
    public function scopeReceivedBy(Builder $query, User $user): void
    {
        $query->whereHas('item', fn (Builder $query) => $query->where('user_id', $user->id));
    }
}
