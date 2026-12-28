<?php

namespace App\Http\Middleware;

use App\Enums\InterestStatus;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'pendingInterests' => fn (): int => $request->user()
                ? Interest::query()->receivedBy($request->user())->where('status', InterestStatus::Pending)
                    ->whereRelation('user', 'suspended_at', null)->count()
                : 0,
            'unreadMessages' => fn (): int => $request->user() ? $this->unreadMessages($request->user()) : 0,
            // Open cases, only counted for moderators.
            'moderationQueue' => fn (): ?int => $request->user()?->is_admin
                ? Item::query()->where('review_status', ReviewStatus::Pending)->count()
                    + Report::query()->where('status', ReportStatus::Open)->count()
                : null,
            'turnstileSiteKey' => Turnstile::enabled() ? config('services.turnstile.site_key') : null,
        ];
    }

    /**
     * Messages waiting in conversations the user can still open.
     */
    private function unreadMessages(User $user): int
    {
        return Message::query()
            ->whereNull('read_at')
            ->where('user_id', '!=', $user->id)
            ->whereNotIn('user_id', $user->blockedIds())
            ->whereRelation('user', 'suspended_at', null)
            // Starting from the user's own accepted requests keeps this to a handful of rows.
            ->whereIn('interest_id', Interest::query()->select('id')
                ->where('status', InterestStatus::Accepted)
                ->whereRelation('item', 'review_status', '!=', ReviewStatus::Removed)
                ->where(fn (Builder $query) => $query
                    ->where('user_id', $user->id)
                    ->orWhereRelation('item', 'user_id', $user->id)))
            ->count();
    }
}
