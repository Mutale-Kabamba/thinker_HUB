<?php

namespace Thinker\JobModule\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Notifications\Concerns\JobModuleNotification;
use Thinker\JobModule\Support\Markdown;

class ListingAwaitingApproval extends Notification implements ShouldQueue
{
    use JobModuleNotification;

    public function __construct(public JobListing $listing, public bool $reapproval = false) {}

    protected function heading(): string
    {
        return $this->reapproval ? 'Listing edited: needs re-approval' : 'New listing awaiting approval';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $l = $this->listing;
        $mail = $this->newMail()
            ->subject($this->heading().': '.$l->title)
            ->greeting($this->heading())
            ->line($this->reapproval
                ? 'A listing was edited after it was approved. It is hidden from the public until you approve it again.'
                : 'A new listing was submitted and is waiting for your approval. It is not public yet.')
            ->line('**Title:** '.Markdown::escape($l->title))
            ->line('**Type:** '.Markdown::escape($l->opportunityTypeLabel()));

        if ($l->organization) {
            $mail->line('**Organisation:** '.Markdown::escape($l->organization));
        }
        if ($owner = $l->owner) {
            $mail->line('**Posted by:** '.Markdown::escape(trim(($owner->name ?? '').' '.(isset($owner->email) ? '<'.$owner->email.'>' : ''))));
        }
        if ($l->deadline) {
            $mail->line('**Closing date:** '.$l->deadline->format('M j, Y'));
        }

        if ($url = JobModule::adminUrl($l)) {
            $mail->action('Review & approve', $url);
        }

        return $mail;
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return $this->databasePayload(
            $this->heading(),
            $this->listing->title.($this->listing->organization ? ' · '.$this->listing->organization : ''),
            JobModule::adminUrl($this->listing),
            'warning',
        );
    }
}
