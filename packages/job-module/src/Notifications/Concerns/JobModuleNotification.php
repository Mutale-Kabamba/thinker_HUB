<?php

namespace Thinker\JobModule\Notifications\Concerns;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;

trait JobModuleNotification
{
    use Queueable;

    /** Set by FailoverMailer when retrying on another mailer. */
    public ?string $mailer = null;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $channels = $this->mailChannels($notifiable);

        if ($this->wantsDatabase()
            && ! $notifiable instanceof AnonymousNotifiable
            && config('job-module.notifications.database', true)
            && method_exists($notifiable, 'notifications')) {
            $channels[] = 'database';
        }

        return $channels;
    }

    /** @return array<int, string> */
    protected function mailChannels(object $notifiable): array
    {
        return $this->wantsMail() ? ['mail'] : [];
    }

    protected function wantsDatabase(): bool
    {
        return true;
    }

    protected function wantsMail(): bool
    {
        return true;
    }

    protected function newMail(): MailMessage
    {
        $mail = new MailMessage;
        if ($this->mailer) {
            $mail->mailer($this->mailer);
        }

        return $mail;
    }

    /**
     * In-app payload. Uses Filament's format when Filament is installed, so it shows in panels.
     *
     * @return array<string, mixed>
     */
    protected function databasePayload(string $title, string $body, ?string $url = null, string $status = 'info'): array
    {
        if (class_exists(\Filament\Notifications\Notification::class)) {
            try {
                $notification = \Filament\Notifications\Notification::make()->title($title)->body($body)->status($status);
                if ($url && class_exists(\Filament\Actions\Action::class)) {
                    $notification->actions([\Filament\Actions\Action::make('open')->label('Open')->url($url)]);
                }

                return $notification->getDatabaseMessage();
            } catch (\Throwable) {
                // fall back to the plain payload
            }
        }

        return ['title' => $title, 'body' => $body, 'url' => $url, 'status' => $status];
    }
}
