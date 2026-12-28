<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Models\Interest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BlockController extends Controller
{
    /**
     * Block someone the user shares a request with. Open requests between the two are closed.
     */
    public function store(Request $request, User $user): RedirectResponse
    {
        $me = $request->user();

        abort_if($user->is($me), 403);

        $between = Interest::query()
            ->where(fn (Builder $query) => $query
                ->where('user_id', $user->id)
                ->whereHas('item', fn (Builder $query) => $query->where('user_id', $me->id)))
            ->orWhere(fn (Builder $query) => $query
                ->where('user_id', $me->id)
                ->whereHas('item', fn (Builder $query) => $query->where('user_id', $user->id)));

        // Only people who met through a request can be blocked, so accounts cannot be probed by id.
        abort_unless((clone $between)->exists(), 404);

        DB::table('blocks')->insertOrIgnore(['user_id' => $me->id, 'blocked_id' => $user->id, 'created_at' => now()]);

        // Open requests are closed but kept, so either side can still report the other.
        Interest::query()
            ->whereIn('id', (clone $between)->pluck('id'))
            ->where('status', InterestStatus::Pending)
            ->update(['status' => InterestStatus::Declined, 'responded_at' => now()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pessoa bloqueada. Deixam de ver as doações um do outro.']);

        // Not back(): the conversation the block may have come from no longer opens.
        return to_route('interests.index');
    }

    // The id is not resolved to an account, so the answer is the same whether it exists or not.
    public function destroy(Request $request, int $user): RedirectResponse
    {
        $request->user()->blockedUsers()->detach($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Bloqueio removido.']);

        return back();
    }
}
