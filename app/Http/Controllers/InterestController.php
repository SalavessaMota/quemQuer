<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Enums\ReportReason;
use App\Enums\ReviewStatus;
use App\Http\Requests\Interests\StoreInterestRequest;
use App\Http\Requests\Interests\UpdateInterestRequest;
use App\Models\Interest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class InterestController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Requests from accounts suspended since are left out.
        $received = Interest::query()
            ->receivedBy($user)
            ->whereRelation('user', 'suspended_at', null)
            ->with(['item.photos', 'user'])
            ->latest()
            ->get()
            ->map(fn (Interest $interest): array => [
                // The donor can always open their own donation, whatever its state.
                ...$this->summary($interest, linked: true),
                'requester' => $interest->user->firstName(),
                'party_id' => $interest->user_id,
                // The requester's contact is only revealed once the donor accepts, and not over a removed donation.
                'contact' => $interest->status === InterestStatus::Accepted && $interest->item->review_status !== ReviewStatus::Removed
                    ? $interest->user->contact()
                    : null,
            ]);

        $sent = $user->interests()
            ->with(['item.photos', 'item.user'])
            ->latest()
            ->get()
            ->map(function (Interest $interest): array {
                $shown = ! self::isMaskedFor($interest);

                return [
                    ...$this->summary($interest, $shown, linked: $interest->item->isPublic()),
                    'donor' => $shown ? $interest->item->user->firstName() : null,
                    'party_id' => $interest->item->user_id,
                    'contact' => $shown && $interest->status === InterestStatus::Accepted ? $interest->item->user->contact() : null,
                ];
            });

        return Inertia::render('interests/Index', [
            'received' => $received->all(),
            'sent' => $sent->all(),
            'reportReasons' => ReportReason::options(),
        ]);
    }

    public function store(StoreInterestRequest $request, Item $item): RedirectResponse
    {
        $item->interests()->firstOrCreate(
            ['user_id' => $request->user()->id],
            ['message' => $request->validated('message'), 'status' => InterestStatus::Pending],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pedido enviado. Avisamos-te quando o doador responder.']);

        return back();
    }

    public function update(UpdateInterestRequest $request, Interest $interest): RedirectResponse
    {
        $status = InterestStatus::from($request->validated('status'));

        // Contacts are never exchanged over a donation that is not public or with a suspended account.
        if ($status === InterestStatus::Accepted && (! $interest->item->isPublic() || $interest->user->isSuspended())) {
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

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === InterestStatus::Accepted
                ? 'Pedido aceite. Os contactos ficaram visíveis para os dois.'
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
     * @return array<string, mixed>
     */
    private function summary(Interest $interest, bool $available = true, bool $linked = true): array
    {
        return [
            'id' => $interest->id,
            'message' => $interest->message,
            'status' => $interest->status->toOption(),
            'created' => $interest->created_at->diffForHumans(),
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
