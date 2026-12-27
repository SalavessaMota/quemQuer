<?php

namespace App\Notifications;

use App\Enums\InterestStatus;
use App\Http\Controllers\InterestController;
use App\Models\Interest;

class InterestAcceptedMail extends PlatformMail
{
    public function __construct(private readonly Interest $interest) {}

    protected function subject(): string
    {
        return 'O teu pedido para «'.$this->interest->item->title.'» foi aceite';
    }

    protected function heading(): string
    {
        return 'O teu pedido foi aceite';
    }

    protected function lines(): array
    {
        return [
            $this->interest->item->user->firstName().' aceitou o teu pedido para «'.$this->interest->item->title.'».',
            'O contacto do doador já está visível na página dos teus pedidos. Combina com ele o dia e o local do levantamento.',
            'És tu que vais buscar o item. Nunca pagues nada, nem portes nem reservas.',
        ];
    }

    protected function stillApplies(): bool
    {
        return $this->interest->status === InterestStatus::Accepted && ! InterestController::isMaskedFor($this->interest);
    }

    protected function actionText(): string
    {
        return 'Ver o contacto';
    }

    protected function actionUrl(): string
    {
        return route('interests.index');
    }
}
