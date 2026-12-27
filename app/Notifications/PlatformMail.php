<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

/**
 * Base for the emails the platform sends about donations and requests.
 * They share one Outlook-safe layout in resources/views/mail and are sent from the queue,
 * so a slow mail server does not hold up the page.
 */
abstract class PlatformMail extends Notification implements ShouldQueue
{
    use Queueable;

    // The donation or request may be deleted before the email goes out.
    public bool $deleteWhenMissingModels = true;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 600];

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
     * Whether what the email says is still true when it leaves the queue.
     */
    abstract protected function stillApplies(): bool;

    /**
     * Queue the email for someone who can receive it and, when it is optional, wants it.
     * A failure to queue it never breaks the request.
     */
    public static function deliver(User $user, self $mail): void
    {
        if (! $mail->wantedBy($user)) {
            return;
        }

        try {
            $user->notify($mail);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function wantedBy(User $user): bool
    {
        return (! $this->optional || $user->email_notifications) && $user->hasVerifiedEmail() && ! $user->isSuspended();
    }

    /**
     * Checked again when the email leaves the queue, which may be much later.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User && $this->wantedBy($notifiable) && $this->stillApplies();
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
