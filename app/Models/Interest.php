<?php

namespace App\Models;

use App\Enums\InterestStatus;
use Database\Factories\InterestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
     * Requests made on items donated by the given user.
     *
     * @param  Builder<Interest>  $query
     */
    public function scopeReceivedBy(Builder $query, User $user): void
    {
        $query->whereHas('item', fn (Builder $query) => $query->where('user_id', $user->id));
    }
}
