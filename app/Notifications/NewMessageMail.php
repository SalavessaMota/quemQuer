<?php

namespace App\Notifications;

use App\Models\Message;

class NewMessageMail extends PlatformMail
{
    public function __construct(private readonly Message $message) {}

    protected function subject(): string
    {
        return 'Tens uma mensagem nova sobre «'.$this->message->interest->item->title.'»';
    }

    protected function heading(): string
    {
        return 'Tens uma mensagem nova';
    }

    protected function lines(): array
    {
        // What was written stays on the site, where it can be reported.
        return [
            $this->message->user->firstName().' escreveu-te sobre «'.$this->message->interest->item->title.'».',
            'Por segurança, a mensagem só se lê no site. Lembra-te: uma doação é sempre gratuita e nunca te pedimos códigos nem pagamentos.',
        ];
    }

    protected function stillApplies(): bool
    {
        $interest = $this->message->interest;

        return $this->message->read_at === null
            && $interest->conversationVisibleTo($interest->otherParty($this->message->user));
    }

    protected function actionText(): string
    {
        return 'Abrir conversa';
    }

    protected function actionUrl(): string
    {
        return route('conversations.show', $this->message->interest);
    }
}
