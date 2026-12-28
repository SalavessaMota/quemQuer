<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Enums\MessageKind;
use App\Enums\RatingOutcome;
use App\Enums\ReportReason;
use App\Enums\ReviewStatus;
use App\Http\Requests\Interests\StoreInterestRequest;
use App\Http\Requests\Interests\UpdateInterestRequest;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Rating;
use App\Models\User;
use App\Notifications\InterestAcceptedMail;
use App\Notifications\NewInterestMail;
use App\Notifications\PlatformMail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InterestController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $cutOff = $user->blockedIds();
        $blockedByMe = $user->blockedUsers()->pluck('users.id')->all();

        // Requests from accounts suspended since are left out.
        $received = Interest::query()
            ->receivedBy($user)
            ->whereRelation('user', 'suspended_at', null)
            ->with(['item.photos', 'item.user', 'user', 'ratings', 'latestMessage.user'])
            ->withCount(['messages as unread_count' => fn (Builder $query) => $query->where('user_id', '!=', $user->id)->whereNull('read_at')])
            ->latest()
            ->get();

        $reputations = User::reputations($received->pluck('user_id')->unique()->values()->all());

        $received = $received
            ->map(fn (Interest $interest): array => [
                // The donor can always open their own donation, whatever its state.
                ...$this->summary($interest, linked: true),
                'requester' => $interest->user->firstName(),
                // How earlier handovers with this person went, to help the donor decide.
                'reputation' => $reputations[$interest->user_id],
                'party_id' => $interest->user_id,
                'blocked' => in_array($interest->user_id, $blockedByMe, true),
                'conversation' => $this->conversation($interest, $user, $cutOff),
            ]);

        $sent = $user->interests()
            ->with(['item.photos', 'item.user', 'user', 'ratings', 'latestMessage.user'])
            ->withCount(['messages as unread_count' => fn (Builder $query) => $query->where('user_id', '!=', $user->id)->whereNull('read_at')])
            ->latest()
            ->get()
            ->map(function (Interest $interest) use ($user, $cutOff, $blockedByMe): array {
                $shown = ! self::isMaskedFor($interest);
                $donorId = $interest->item->user_id;

                return [
                    ...$this->summary($interest, $shown, linked: $interest->item->isPublic() && ! in_array($donorId, $cutOff, true)),
                    'donor' => $shown ? $interest->item->user->firstName() : null,
                    'party_id' => $donorId,
                    'blocked' => in_array($donorId, $blockedByMe, true),
                    'conversation' => $this->conversation($interest, $user, $cutOff),
                ];
            });

        return Inertia::render('interests/Index', [
            'received' => $received->all(),
            'sent' => $sent->all(),
            'reportReasons' => ReportReason::options(),
            'ratingOutcomes' => RatingOutcome::options(),
        ]);
    }

    public function store(StoreInterestRequest $request, Item $item): RedirectResponse
    {
        $interest = $item->interests()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['message' => $request->validated('message'), 'status' => InterestStatus::Pending],
        );

        if ($interest->wasRecentlyCreated) {
            PlatformMail::deliver($item->user, new NewInterestMail($interest));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pedido enviado. Avisamos-te quando o doador responder.']);

        return back();
    }

    public function update(UpdateInterestRequest $request, Interest $interest): RedirectResponse
    {
        $status = InterestStatus::from($request->validated('status'));

        // Contacts are never exchanged over a donation that is not public or with a suspended account.
        if ($status === InterestStatus::Accepted
            && (! $interest->item->isPublic() || $interest->user->isSuspended() || $request->user()->hasBlockWith($interest->user))) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => 'Este pedido já não pode ser aceite.']);

            return back();
        }

        // A request is answered once; the condition also covers two simultaneous answers.
        $answered = Interest::query()
            ->whereKey($interest->id)
            ->where('status', InterestStatus::Pending)
            ->update(['status' => $status, 'responded_at' => now()]);

        if ($answered === 0) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => 'Este pedido já tinha sido respondido.']);

            return back();
        }

        if ($status === InterestStatus::Accepted && $interest->item->status === ItemStatus::Available) {
            $interest->item->update(['status' => ItemStatus::Reserved]);
        }

        if ($status === InterestStatus::Accepted) {
            PlatformMail::deliver($interest->user, new InterestAcceptedMail($interest->refresh()));
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === InterestStatus::Accepted
                ? 'Pedido aceite. Já podem falar um com o outro.'
                : 'Pedido recusado.',
        ]);

        return back();
    }

    public function destroy(Interest $interest): RedirectResponse
    {
        Gate::authorize('withdraw', $interest);

        // Only an unanswered request can be withdrawn, also if the donor answers at the same moment.
        $withdrawn = Interest::query()
            ->whereKey($interest->id)
            ->where('status', InterestStatus::Pending)
            ->delete();

        Inertia::flash('toast', $withdrawn === 0
            ? ['type' => 'warning', 'message' => 'Este pedido já tinha sido respondido.']
            : ['type' => 'success', 'message' => 'Pedido cancelado.']);

        return back();
    }

    /**
     * Whether the requester should see nothing of the donation any more.
     *
     * A removed donation or a suspended donor is always hidden. A donation that is only
     * waiting for review stays visible to someone whose request was already accepted,
     * so a handover that is under way is not cut off.
     */
    public static function isMaskedFor(Interest $interest): bool
    {
        $item = $interest->item;

        if ($item->review_status === ReviewStatus::Removed || $item->user->isSuspended()) {
            return true;
        }

        return ! $item->isPublic() && $interest->status !== InterestStatus::Accepted;
    }

    /**
     * What the requests page shows of a conversation: how much is unread and how it last went.
     *
     * @param  list<int>  $cutOff
     * @return array{unread: int, last: string|null}|null
     */
    private function conversation(Interest $interest, User $viewer, array $cutOff): ?array
    {
        if (! $interest->conversationVisibleTo($viewer, $cutOff)) {
            return null;
        }

        $last = $interest->latestMessage;

        return [
            'unread' => (int) $interest->getAttribute('unread_count'),
            'last' => $last === null ? null : ($last->user_id === $viewer->id ? 'Tu' : $last->user->firstName()).': '
                .($last->kind === MessageKind::Phone ? ($last->user_id === $viewer->id ? 'partilhaste o telefone' : 'partilhou o telefone') : '"'.Str::limit(Str::squish((string) $last->body), 80).'"'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Interest $interest, bool $available = true, bool $linked = true): array
    {
        return [
            'id' => $interest->id,
            'message' => $interest->message,
            'status' => $interest->status->toOption(),
            'created' => $interest->created_at->diffForHumans(),
            // The viewer's own answer to "how did it go?", once the request was accepted.
            'my_rating' => $interest->ratings->first(fn (Rating $rating): bool => $rating->user_id === request()->user()?->id)?->outcome->toOption(),
            'item' => [
                // No link when the viewer could not open the donation's page.
                'id' => $available && $linked ? $interest->item->id : null,
                'title' => $available ? $interest->item->title : 'Doação indisponível',
                'photo' => $available ? $interest->item->photos->first()?->url : null,
                'status' => $interest->item->status->toOption(),
            ],
        ];
    }
}
