<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Base for the emails the platform sends about donations and requests.
 * They share one Outlook-safe layout in resources/views/mail.
 */
abstract class PlatformMail extends Notification
{
    /** Whether the person can turn this email off in the profile. */
    protected bool $optional = true;

    abstract protected function subject(): string;

    abstract protected function heading(): string;

    /**
     * @return list<string>
     */
    abstract protected function lines(): array;

    abstract protected function actionText(): string;

    abstract protected function actionUrl(): string;

    /**
     * Send to someone who can receive the email and, when it is optional, wants it. A mail failure never breaks the request.
     */
    public static function deliver(User $user, self $mail): void
    {
        if (($mail->optional && ! $user->email_notifications) || ! $user->hasVerifiedEmail() || $user->isSuspended()) {
            return;
        }

        try {
            $user->notify($mail);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = [
            'heading' => $this->heading(),
            'lines' => $this->lines(),
            'actionText' => $this->actionText(),
            'actionUrl' => $this->actionUrl(),
            'preferencesUrl' => $this->optional ? route('profile.edit') : null,
            'appName' => config('app.name'),
        ];

        return (new MailMessage)
            ->subject($this->subject())
            ->view(['html' => 'mail.notification', 'text' => 'mail.notification-text'], $data);
    }
}
