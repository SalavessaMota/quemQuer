<?php

namespace App\Notifications;

use App\Models\Item;

class DonationRemovedMail extends PlatformMail
{
    // A removal is always told to the donor.
    protected bool $optional = false;

    public function __construct(private readonly Item $item) {}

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
            'Motivo: '.$this->item->removal_reason,
            'Se a corrigires, volta a ser revista antes de ficar pública.',
        ];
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
