<?php

namespace App\Notifications;

use App\Enums\ReviewStatus;
use App\Models\Item;

class DonationRemovedMail extends PlatformMail
{
    // A removal is always told to the donor.
    protected bool $optional = false;

    // Kept apart from the donation: the reason is cleared there if it is corrected before the email leaves.
    private readonly string $reason;

    public function __construct(private readonly Item $item)
    {
        $this->reason = (string) $item->removal_reason;
    }

    protected function subject(): string
    {
        return 'A tua doação «'.$this->item->title.'» foi removida';
    }

    protected function heading(): string
    {
        return 'A tua doação foi removida';
    }

    protected function lines(): array
    {
        return [
            'A nossa equipa removeu a doação «'.$this->item->title.'».',
            'Motivo: '.$this->reason,
            'Se a corrigires, volta a ser revista antes de ficar pública.',
        ];
    }

    protected function stillApplies(): bool
    {
        return $this->item->review_status === ReviewStatus::Removed;
    }

    protected function actionText(): string
    {
        return 'Ver as minhas doações';
    }

    protected function actionUrl(): string
    {
        return route('items.mine');
    }
}
