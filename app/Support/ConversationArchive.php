<?php

namespace App\Support;

use App\Enums\MessageKind;
use App\Enums\ReportStatus;
use App\Http\Controllers\ConversationController;
use App\Models\Interest;
use App\Models\Message;
use App\Models\Report;
use Illuminate\Database\Eloquent\Builder;

/**
 * Keeps a copy of a reported conversation when it is about to be deleted,
 * so deleting a donation or an account does not erase what a moderator has yet to read.
 */
class ConversationArchive
{
    /**
     * @param  Builder<Interest>  $interests  the requests about to be deleted
     */
    public static function keepReported(Builder $interests): void
    {
        Report::query()
            ->where('reportable_type', (new Interest)->getMorphClass())
            ->where('status', ReportStatus::Open)
            ->whereIn('reportable_id', $interests->select('interests.id'))
            ->get()
            ->each(function (Report $report): void {
                $interest = Interest::query()->with(['item.user', 'user', 'messages.user'])->find($report->reportable_id);

                if ($interest !== null) {
                    $report->forceFill(['transcript' => self::transcript($interest)])->save();
                }
            });
    }

    /**
     * The messages with first names only: the contact details of a deleted account are not kept.
     * The account ids let a moderator still act on an account that was not deleted.
     *
     * @return array<string, mixed>
     */
    private static function transcript(Interest $interest): array
    {
        return [
            'title' => $interest->item->title,
            'donor' => $interest->item->user->firstName(),
            'requester' => $interest->user->firstName(),
            // As text, so they compare the same way in a JSON query on every database.
            'donor_id' => (string) $interest->item->user_id,
            'requester_id' => (string) $interest->user_id,
            'messages' => $interest->messages->sortBy('id')->values()
                ->map(fn (Message $message): array => [
                    'id' => $message->id,
                    'author' => $message->user->firstName(),
                    'donor' => $message->user_id === $interest->item->user_id,
                    'body' => $message->kind === MessageKind::Phone ? 'Partilhou o telefone.' : $message->body,
                    'flagged' => $message->flagged,
                    'time' => ConversationController::localTime($message)->isoFormat('D MMM YYYY, HH:mm'),
                ])->all(),
        ];
    }
}
