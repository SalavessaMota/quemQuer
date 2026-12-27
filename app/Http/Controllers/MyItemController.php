<?php

namespace App\Http\Controllers;

use App\Enums\InterestStatus;
use App\Enums\ItemStatus;
use App\Http\Requests\Items\UpdateItemStatusRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MyItemController extends Controller
{
    public function index(Request $request): Response
    {
        $items = $request->user()->items()
            ->with('photos')
            ->withCount(['interests as pending_interests_count' => fn (Builder $query) => $query
                ->where('status', InterestStatus::Pending)
                ->whereRelation('user', 'suspended_at', null)])
            ->latest()
            ->get();

        return Inertia::render('items/Mine', [
            'items' => ItemResource::collection($items)->resolve(),
            'statuses' => ItemStatus::options(),
        ]);
    }

    public function updateStatus(UpdateItemStatusRequest $request, Item $item): RedirectResponse
    {
        $item->update(['status' => $request->validated('status')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Estado atualizado.']);

        return back();
    }
}
