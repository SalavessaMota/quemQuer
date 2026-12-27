<?php

namespace App\Notifications;

use App\Enums\InterestStatus;
use App\Models\Interest;

class NewInterestMail extends PlatformMail
{
    public function __construct(private readonly Interest $interest) {}

    protected function subject(): string
    {
        return 'Tens um novo pedido para «'.$this->interest->item->title.'»';
    }

    protected function heading(): string
    {
        return 'Alguém quer a tua doação';
    }

    protected function lines(): array
    {
        // The requester's own words stay on the site, where they can be reported.
        return [
            $this->interest->user->firstName().' enviou um pedido para «'.$this->interest->item->title.'».',
            'Vê a mensagem e responde na página dos teus pedidos. Os contactos só são partilhados se aceitares.',
        ];
    }

    protected function stillApplies(): bool
    {
        return $this->interest->status === InterestStatus::Pending && $this->interest->item->isPublic();
    }

    protected function actionText(): string
    {
        return 'Ver o pedido';
    }

    protected function actionUrl(): string
    {
        return route('interests.index');
    }
}
