<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageKind;
use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ConversationController;
use App\Http\Requests\Admin\RemoveItemRequest;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Message;
use App\Models\ModerationAction;
use App\Models\Report;
use App\Models\User;
use App\Notifications\DonationRemovedMail;
use App\Notifications\PlatformMail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ModerationController extends Controller
{
    public function index(): Response
    {
        $pending = Item::query()
            ->where('review_status', ReviewStatus::Pending)
            ->with(['photos', 'user'])
            ->oldest()
            ->get()
            ->map(fn (Item $item): array => [
                ...$this->itemSummary($item),
                'description' => $item->description,
                'locality' => $item->locality,
                'note' => $item->review_note,
                'previous_removal' => $item->removal_reason,
                'created' => $item->created_at->diffForHumans(),
                // Sent back with "approve" so a donation edited in the meantime is not approved unseen.
                'version' => $item->updated_at->toIso8601String(),
            ]);

        $reports = Report::query()
            ->where('status', ReportStatus::Open)
            ->with(['user', 'reportable' => fn ($morph) => $morph->morphWith([
                Item::class => ['photos', 'user'],
                Interest::class => ['item.user', 'user'],
            ])])
            ->oldest()
            ->get()
            ->map(fn (Report $report): array => [
                'id' => $report->id,
                'reason' => $report->reason->label(),
                'details' => $report->details,
                'created' => $report->created_at->diffForHumans(),
                'reporter' => $this->userSummary($report->user),
                'item' => $report->reportable instanceof Item ? $this->itemSummary($report->reportable) : null,
                'user' => $report->reportable instanceof User ? $this->userSummary($report->reportable) : null,
                'conversation' => match (true) {
                    $report->reportable instanceof Interest => [
                        'title' => $report->reportable->item->title,
                        // The person reported is the other side of the conversation.
                        'user' => $this->userSummary($report->reportable->otherParty($report->user)),
                    ],
                    // The donation or an account was deleted since; a copy of the conversation was kept.
                    $report->transcript !== null => [
                        'title' => $report->transcript['title'],
                        'user' => ($reported = $this->keptParty($report, reported: true)) ? $this->userSummary($reported) : null,
                    ],
                    default => null,
                },
            ]);

        return Inertia::render('admin/Index', [
            'pending' => $pending->all(),
            'reports' => $reports->all(),
            'suspended' => User::query()->whereNotNull('suspended_at')->latest('suspended_at')->get()
                ->map(fn (User $user): array => [...$this->userSummary($user), 'reason' => $user->suspension_reason])
                ->all(),
        ]);
    }

    public function approve(Request $request, Item $item): RedirectResponse
    {
        $version = $request->validate(['version' => ['required', 'string']])['version'];

        // Approve only what the moderator saw: still pending, and not edited since the panel loaded.
        $approved = $item->updated_at->toIso8601String() === $version
            ? Item::query()
                ->whereKey($item->id)
                ->where('review_status', ReviewStatus::Pending)
                ->where('updated_at', $item->getRawOriginal('updated_at'))
                ->update([
                    'review_status' => ReviewStatus::Approved,
                    'review_note' => null,
                    'removal_reason' => null,
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ])
            : 0;

        if ($approved === 0) {
            return $this->stale('Esta doação mudou desde que abriste o painel. Revê-a de novo.');
        }

        $item->refresh();

        if (! $item->user->isSuspended()) {
            $item->publishPhotos();
        }

        $this->closeReports($request->user(), $item, ReportStatus::Dismissed);
        ModerationAction::record($request->user(), 'item.approved', $item);

        return $this->done('Doação aprovada.');
    }

    public function remove(RemoveItemRequest $request, Item $item): RedirectResponse
    {
        // Photos first: if they cannot be moved, nothing is marked as removed and the action can be repeated.
        $item->hidePhotos();

        if ($item->review_status === ReviewStatus::Removed) {
            return $this->stale('Esta doação já tinha sido removida.');
        }

        $item->forceFill([
            'review_status' => ReviewStatus::Removed,
            'removal_reason' => $request->validated('reason'),
            'reviewed_at' => now(),
        ])->save();

        // New donations from this account are reviewed for a while, even if this one is deleted.
        $item->user->placeUnderReview();

        $this->closeReports($request->user(), $item, ReportStatus::Resolved);
        ModerationAction::record($request->user(), 'item.removed', $item, $request->validated('reason'));

        // Last, so a slow mail server cannot leave the removal half done.
        PlatformMail::deliver($item->user, new DonationRemovedMail($item));

        return $this->done('Doação removida. O doador vê o motivo nas suas doações.');
    }

    public function resolveReport(Request $request, Report $report): RedirectResponse
    {
        $status = $request->validate([
            'status' => ['required', Rule::enum(ReportStatus::class)->only([ReportStatus::Resolved, ReportStatus::Dismissed])],
        ])['status'];

        $closed = Report::query()
            ->whereKey($report->id)
            ->where('status', ReportStatus::Open)
            ->update(['status' => $status, 'resolved_at' => now(), 'resolved_by' => $request->user()->id]);

        if ($closed === 0) {
            return $this->stale('Esta denúncia já tinha sido fechada.');
        }

        ModerationAction::record($request->user(), 'report.'.$status, $report);

        return $this->done('Denúncia fechada.');
    }

    /**
     * Read a conversation that one of its two sides reported. Every reading is logged.
     */
    public function conversation(Request $request, Report $report): Response
    {
        $interest = $report->reportable;

        // Only while the report is open: a closed one gives no standing way in.
        abort_unless($report->reportable_type === (new Interest)->getMorphClass() && $report->status === ReportStatus::Open, 404);
        abort_unless($interest instanceof Interest || $report->transcript !== null, 404);

        ModerationAction::record($request->user(), 'conversation.viewed', $report);

        $summary = [
            'id' => $report->id,
            'reason' => $report->reason->label(),
            'details' => $report->details,
            'reporter' => $this->userSummary($report->user),
        ];

        if (! $interest instanceof Interest) {
            return Inertia::render('admin/Conversation', [
                'report' => $summary,
                'kept' => true,
                'title' => $report->transcript['title'],
                'donor' => $this->keptPerson($report, 'donor'),
                'requester' => $this->keptPerson($report, 'requester'),
                'messages' => $report->transcript['messages'],
            ]);
        }

        return Inertia::render('admin/Conversation', [
            'report' => $summary,
            'kept' => false,
            'title' => $interest->item->title,
            'donor' => ['name' => $interest->item->user->name, 'email' => $interest->item->user->email],
            'requester' => ['name' => $interest->user->name, 'email' => $interest->user->email],
            'messages' => $interest->messages()->with('user')->oldest('id')->get()
                ->map(fn (Message $message): array => [
                    'id' => $message->id,
                    'author' => $message->user->name,
                    'donor' => $message->user_id === $interest->item->user_id,
                    'body' => $message->kind === MessageKind::Phone ? 'Partilhou o telefone.' : $message->body,
                    'flagged' => $message->flagged,
                    'time' => ConversationController::localTime($message)->isoFormat('D MMM YYYY, HH:mm'),
                ])->all(),
        ]);
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        // Moderators cannot suspend themselves or each other.
        abort_if($user->is_admin, 403);

        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'motivo'])['reason'];

        $user->forceFill(['suspended_at' => now(), 'suspension_reason' => $reason])->save();

        $user->items()->with('photos')->get()->each->hidePhotos();

        $this->closeReports($request->user(), $user, ReportStatus::Resolved);

        // Reports on conversations this account took part in are answered by the suspension too.
        Report::query()
            ->where('reportable_type', (new Interest)->getMorphClass())
            ->where('status', ReportStatus::Open)
            ->where('user_id', '!=', $user->id)
            ->whereIn('reportable_id', Interest::query()->select('id')
                ->where(fn (Builder $query) => $query->where('user_id', $user->id)->orWhereRelation('item', 'user_id', $user->id)))
            ->update(['status' => ReportStatus::Resolved, 'resolved_at' => now(), 'resolved_by' => $request->user()->id]);

        // And on conversations of which only the kept copy is left.
        Report::query()
            ->where('reportable_type', (new Interest)->getMorphClass())
            ->where('status', ReportStatus::Open)
            ->where('user_id', '!=', $user->id)
            ->where(fn (Builder $query) => $query
                ->where('transcript->donor_id', (string) $user->id)
                ->orWhere('transcript->requester_id', (string) $user->id))
            ->update(['status' => ReportStatus::Resolved, 'resolved_at' => now(), 'resolved_by' => $request->user()->id]);

        ModerationAction::record($request->user(), 'user.suspended', $user, $reason);

        return $this->done('Conta suspensa. As doações dessa conta deixaram de estar visíveis.');
    }

    public function reinstate(Request $request, User $user): RedirectResponse
    {
        $user->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();

        // Photos of donations that were removed stay private, also after the donor edited them, until approved again.
        $user->items()
            ->where('review_status', '!=', ReviewStatus::Removed)
            ->whereNull('removal_reason')
            ->with('photos')->get()->each->publishPhotos();

        ModerationAction::record($request->user(), 'user.reinstated', $user);

        return $this->done('Conta reativada.');
    }

    /**
     * An account of a kept conversation, if it still exists: by role, or the one that was reported.
     */
    private function keptParty(Report $report, ?string $role = null, bool $reported = false): ?User
    {
        $transcript = $report->transcript ?? [];

        if ($reported) {
            $role = ($transcript['donor_id'] ?? null) === (string) $report->user_id ? 'requester' : 'donor';
        }

        $id = $transcript[$role.'_id'] ?? null;

        return $id === null ? null : User::query()->whereKey((int) $id)->first();
    }

    /**
     * @return array{name: string, email: string|null}
     */
    private function keptPerson(Report $report, string $role): array
    {
        $user = $this->keptParty($report, $role);

        // A deleted account leaves only the first name that was kept with the conversation.
        return $user !== null
            ? ['name' => $user->name, 'email' => $user->email]
            : ['name' => (string) ($report->transcript[$role] ?? ''), 'email' => null];
    }

    private function closeReports(User $moderator, Item|User $target, ReportStatus $status): void
    {
        Report::query()
            ->where('reportable_type', $target->getMorphClass())
            ->where('reportable_id', $target->getKey())
            ->where('status', ReportStatus::Open)
            ->update(['status' => $status, 'resolved_at' => now(), 'resolved_by' => $moderator->id]);
    }

    private function stale(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'warning', 'message' => $message]);

        return back();
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function itemSummary(Item $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'photo' => $item->photos->first()?->url,
            'review' => $item->review_status->toOption(),
            'donor' => $this->userSummary($item->user),
        ];
    }

    /**
     * Moderators see the account details they need to act on a case.
     *
     * @return array<string, mixed>
     */
    private function userSummary(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => $user->is_admin,
            'suspended' => $user->isSuspended(),
        ];
    }
}
