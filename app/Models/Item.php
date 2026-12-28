<?php

namespace App\Models;

use App\Enums\Category;
use App\Enums\Condition;
use App\Enums\District;
use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Enums\ReviewStatus;
use App\Support\ConversationArchive;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $description
 * @property Category $category
 * @property Condition $condition
 * @property District $district
 * @property string|null $locality
 * @property ItemStatus $status
 * @property ReviewStatus $review_status
 * @property string|null $review_note
 * @property string|null $removal_reason
 * @property Carbon|null $reviewed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['title', 'description', 'category', 'condition', 'district', 'locality', 'status'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    public const MAX_PHOTOS = 5;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => Category::class,
            'condition' => Condition::class,
            'district' => District::class,
            'status' => ItemStatus::class,
            'review_status' => ReviewStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ItemPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ItemPhoto::class)->orderBy('position')->orderBy('id');
    }

    protected static function booted(): void
    {
        // Deleting a donation must not erase a conversation someone reported.
        static::deleting(fn (Item $item) => ConversationArchive::keepReported(Interest::query()->where('item_id', $item->id)));
    }

    /**
     * A donation with a request accepted not long ago stays, so the other person can still rate
     * the handover and the conversation is not lost.
     */
    public function hasRecentAcceptedRequest(): bool
    {
        return $this->interests()
            ->where('status', InterestStatus::Accepted)
            ->where('responded_at', '>', now()->subDays((int) config('moderation.keep_accepted_days')))
            ->exists();
    }

    /**
     * @return HasMany<Interest, $this>
     */
    public function interests(): HasMany
    {
        return $this->hasMany(Interest::class);
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }

    public function photoDirectory(): string
    {
        return "items/{$this->id}";
    }

    public function deleteWithPhotos(): void
    {
        Storage::disk(ItemPhoto::PUBLIC_DISK)->deleteDirectory($this->photoDirectory());
        Storage::disk(ItemPhoto::PRIVATE_DISK)->deleteDirectory($this->photoDirectory());

        $this->delete();
    }

    /**
     * Take the photos off the public web, for removed donations and suspended accounts.
     */
    public function hidePhotos(): void
    {
        $this->photos->each->moveTo(ItemPhoto::PRIVATE_DISK);
    }

    public function publishPhotos(): void
    {
        $this->photos->each->moveTo(ItemPhoto::PUBLIC_DISK);
    }

    /**
     * Items that still show up in public listings.
     *
     * @param  Builder<Item>  $query
     */
    public function scopeListed(Builder $query): void
    {
        $query
            ->where('status', '!=', ItemStatus::Donated)
            ->where('review_status', ReviewStatus::Approved)
            ->whereRelation('user', 'suspended_at', null);
    }

    /**
     * Leave out donations of people the viewer blocked or was blocked by.
     *
     * @param  Builder<Item>  $query
     */
    public function scopeWithoutBlocked(Builder $query, ?User $viewer): void
    {
        $query->when($viewer?->blockedIds(), fn (Builder $query, array $ids) => $query->whereNotIn('user_id', $ids));
    }

    /**
     * Whether people other than the donor and the moderators can see it.
     */
    public function isPublic(): bool
    {
        return $this->review_status === ReviewStatus::Approved && ! $this->user->isSuspended();
    }

    /**
     * @param  Builder<Item>  $query
     * @param  array{q?: string|null, categoria?: list<string>, estado?: list<string>, distrito?: string|null, reservados?: bool}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $term = trim((string) ($filters['q'] ?? ''));

        $query
            ->when($term !== '', function (Builder $query) use ($term): void {
                // An explicit escape character behaves the same on every database.
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
                // PostgreSQL's LIKE is case-sensitive, unlike SQLite's and MySQL's.
                $operator = $query->getModel()->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

                $query->where(fn (Builder $query) => $query
                    ->whereRaw("title {$operator} ? escape '!'", [$like])
                    ->orWhereRaw("description {$operator} ? escape '!'", [$like]));
            })
            ->when($filters['categoria'] ?? [], fn (Builder $query, array $values) => $query->whereIn('category', $values))
            ->when($filters['estado'] ?? [], fn (Builder $query, array $values) => $query->whereIn('condition', $values))
            ->when($filters['distrito'] ?? null, fn (Builder $query, string $value) => $query->where('district', $value))
            ->when(! ($filters['reservados'] ?? true), fn (Builder $query) => $query->where('status', ItemStatus::Available));
    }
}
