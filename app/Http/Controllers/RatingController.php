<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Enums\RatingOutcome;
use App\Models\Interest;
use App\Models\Rating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RatingController extends Controller
{
    /**
     * Each side of an accepted request says how the handover went. Sending it again replaces the answer.
     * A block does not stop it: blocking must not be a way to escape a rating.
     */
    public function store(Request $request, Interest $interest): RedirectResponse
    {
        $user = $request->user();
        $isDonor = $interest->item->isOwnedBy($user);

        abort_unless($isDonor || $interest->user_id === $user->id, 403);
        abort_unless($interest->status === InterestStatus::Accepted, 403);

        $other = $isDonor ? $interest->user : $interest->item->user;

        $data = $request->validate([
            'outcome' => ['required', Rule::enum(RatingOutcome::class)],
        ], attributes: ['outcome' => 'avaliação']);

        Rating::query()->updateOrCreate(
            ['interest_id' => $interest->id, 'user_id' => $user->id],
            ['rated_id' => $other->id, 'outcome' => $data['outcome']],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Obrigado. A tua avaliação ficou registada.']);

        return back();
    }
}
