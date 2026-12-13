<?php

namespace App\Notifications;

use App\Models\HubPost;
use App\Notifications\Concerns\ResolvesMailPersonalization;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells admins a contributor's hub post is waiting for approval (new, or edited after going live).
 * Sent synchronously (no queue), matching the hub application emails.
 */
class HubPostAwaitingApprovalNotification extends Notification
{
    use ResolvesMailPersonalization;

    public function __construct(
        public readonly HubPost $post,
        public readonly bool $isReapproval = false,
    ) {}

    public function via(object $notifiable): array
    {
        // On-demand (email-only) recipients have no database row to attach to.
        if ($notifiable instanceof \Illuminate\Notifications\AnonymousNotifiable) {
            return ['mail'];
        }

        $channels = ['database'];

        if (filled($notifiable->email ?? null)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function reviewUrl(): string
    {
        return route('filament.admin.resources.hub-posts.edit', ['record' => $this->post]);
    }

    public function typeLabel(): string
    {
        return HubPost::TYPES[$this->post->type] ?? 'Post';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $prefix = $this->isReapproval ? 'Re-approval needed' : 'Awaiting approval';

        return (new MailMessage)
            ->subject("{$prefix}: {$this->post->title} ({$this->typeLabel()})")
            ->view('emails.hub-post-awaiting-approval', [
                'post' => $this->post,
                'isReapproval' => $this->isReapproval,
                'typeLabel' => $this->typeLabel(),
                'reviewUrl' => $this->reviewUrl(),
                'recipientName' => $this->resolveRecipientName($notifiable),
            ]);
    }

    public function toArray(object $notifiable): array
    {
        $author = $this->post->author?->name ?? 'A contributor';

        return FilamentNotification::make()
            ->title($this->isReapproval ? 'Listing updated: re-approval needed' : 'New listing awaiting approval')
            ->body("{$author} · {$this->typeLabel()}: {$this->post->title}")
            ->icon('heroicon-o-clock')
            ->iconColor('warning')
            ->actions([
                Action::make('review')
                    ->label('Review & approve')
                    ->url($this->reviewUrl())
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }
}
