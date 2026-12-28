<?php

namespace App\Notifications;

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
            'Já podem falar um com o outro no site. Combina com o doador o dia e o local do levantamento.',
            'És tu que vais buscar o item. Nunca pagues nada, nem portes nem reservas.',
        ];
    }

    protected function stillApplies(): bool
    {
        // The email leads to the conversation, so it only goes out while that still opens.
        return $this->interest->conversationVisibleTo($this->interest->user);
    }

    protected function actionText(): string
    {
        return 'Abrir conversa';
    }

    protected function actionUrl(): string
    {
        return route('conversations.show', $this->interest);
    }
}
