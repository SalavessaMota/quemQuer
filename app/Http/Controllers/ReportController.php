<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Enums\ReviewStatus;
use App\Http\Requests\Reports\StoreReportRequest;
use App\Models\Interest;
use App\Models\Item;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReportController extends Controller
{
    public function store(StoreReportRequest $request): RedirectResponse
    {
        /** @var Item|User|Interest $target */
        $target = $request->target();

        // One report per person and target. Reporting again while it is open changes nothing;
        // after it was closed, it opens again with the new reason.
        $report = Report::query()->firstOrNew([
            'user_id' => $request->user()->id,
            'reportable_type' => $target->getMorphClass(),
            'reportable_id' => $target->getKey(),
        ]);

        if (! $report->exists) {
            try {
                $report->fill($request->safe()->only(['reason', 'details']))->save();
            } catch (UniqueConstraintViolationException) {
                // The same report arrived twice at once; one is enough.
            }
        } elseif ($report->status !== ReportStatus::Open) {
            $report->fill($request->safe()->only(['reason', 'details']))->forceFill([
                'status' => ReportStatus::Open,
                'resolved_at' => null,
                'resolved_by' => null,
                'reopened' => $report->reopened + 1,
            ])->save();
        }

        if ($target instanceof Item) {
            $this->hideIfReportedEnough($target);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Obrigado. Vamos analisar a tua denúncia.']);

        return back();
    }

    /**
     * Several accounts reporting the same donation take it out of the listing until it is reviewed.
     */
    private function hideIfReportedEnough(Item $item): void
    {
        // Reopened reports and reports from new or suspended accounts do not count,
        // so a few throwaway accounts cannot take a donation down.
        $open = Report::query()
            ->where('reportable_type', $item->getMorphClass())
            ->where('reportable_id', $item->id)
            ->where('status', ReportStatus::Open)
            ->where('reopened', 0)
            ->whereHas('user', fn (Builder $query) => $query
                ->whereNull('suspended_at')
                ->where('created_at', '<=', now()->subDays((int) config('moderation.report_min_account_age_days'))))
            ->count();

        if ($open >= config('moderation.reports_to_hide')) {
            $hidden = Item::query()
                ->whereKey($item->id)
                ->where('review_status', ReviewStatus::Approved)
                ->update(['review_status' => ReviewStatus::Pending, 'review_note' => 'Ocultada por denúncias', 'updated_at' => now()]);

            if ($hidden > 0) {
                $item->user->placeUnderReview();
            }
        }
    }
}
