<?php

namespace App\Console\Commands;

use App\Enums\ReportStatus;
use App\Models\Report;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:purge-transcripts')]
#[Description('Erase the kept copies of reported conversations once their report has been closed long enough')]
class PurgeTranscripts extends Command
{
    public function handle(): int
    {
        $erased = Report::query()
            ->whereNotNull('transcript')
            ->where('status', '!=', ReportStatus::Open)
            ->where('resolved_at', '<', now()->subDays((int) config('moderation.transcript_days')))
            ->update(['transcript' => null]);

        $this->info("Erased {$erased} kept conversation(s).");

        return self::SUCCESS;
    }
}
