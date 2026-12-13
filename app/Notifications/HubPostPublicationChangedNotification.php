<?php

namespace App\Notifications;

use App\Models\HubPost;
use App\Notifications\Concerns\ResolvesMailPersonalization;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a contributor their hub post was approved (now live) or unpublished by an admin.
 * Sent synchronously (no queue), matching the hub application emails.
 */
class HubPostPublicationChangedNotification extends Notification
{
    use ResolvesMailPersonalization;

    public function __construct(
        public readonly HubPost $post,
        public readonly bool $isLive,
    ) {}

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (filled($notifiable->email ?? null)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function publicUrl(): string
    {
        return route('hub.show', $this->post);
    }

    public function editUrl(): string
    {
        return route('filament.contributor.resources.hub-posts.edit', ['record' => $this->post]);
    }

    public function applicationsUrl(): ?string
    {
        return $this->post->type === 'opportunity'
            ? route('filament.contributor.resources.hub-posts.applications', ['record' => $this->post])
            : null;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->isLive
                ? "Approved & live: {$this->post->title}"
                : "Unpublished: {$this->post->title}")
            ->view('emails.hub-post-publication-changed', [
                'post' => $this->post,
                'isLive' => $this->isLive,
                'typeLabel' => HubPost::TYPES[$this->post->type] ?? 'Post',
                'publicUrl' => $this->publicUrl(),
                'editUrl' => $this->editUrl(),
                'applicationsUrl' => $this->applicationsUrl(),
                'recipientName' => $this->resolveRecipientName($notifiable),
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $action = $this->isLive
            ? Action::make('view')->label('View live listing')->url($this->publicUrl())->openUrlInNewTab()->markAsRead()
            : Action::make('edit')->label('Edit listing')->url($this->editUrl())->markAsRead();

        return FilamentNotification::make()
            ->title($this->isLive ? 'Your listing is live' : 'Your listing was unpublished')
            ->body($this->post->title)
            ->icon($this->isLive ? 'heroicon-o-check-circle' : 'heroicon-o-eye-slash')
            ->iconColor($this->isLive ? 'success' : 'warning')
            ->actions([$action])
            ->getDatabaseMessage();
    }
}
