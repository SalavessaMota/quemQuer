<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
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

        $received = Interest::query()
            ->receivedBy($user)
            ->with(['item.photos', 'user'])
            ->latest()
            ->get()
            ->map(fn (Interest $interest): array => [
                ...$this->summary($interest),
                'requester' => $interest->user->firstName(),
                // The requester's contact is only revealed once the donor accepts.
                'contact' => $interest->status === InterestStatus::Accepted ? $interest->user->contact() : null,
            ]);

        $sent = $user->interests()
            ->with(['item.photos', 'item.user'])
            ->latest()
            ->get()
            ->map(fn (Interest $interest): array => [
                ...$this->summary($interest),
                'donor' => $interest->item->user->firstName(),
                'contact' => $interest->status === InterestStatus::Accepted ? $interest->item->user->contact() : null,
            ]);

        return Inertia::render('interests/Index', [
            'received' => $received->all(),
            'sent' => $sent->all(),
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
     * @return array<string, mixed>
     */
    private function summary(Interest $interest): array
    {
        return [
            'id' => $interest->id,
            'message' => $interest->message,
            'status' => $interest->status->toOption(),
            'created' => $interest->created_at->diffForHumans(),
            'item' => [
                'id' => $interest->item->id,
                'title' => $interest->item->title,
                'photo' => $interest->item->photos->first()?->url,
                'status' => $interest->item->status->toOption(),
            ],
        ];
    }
}
