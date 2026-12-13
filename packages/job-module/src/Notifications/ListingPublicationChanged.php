<?php

namespace Thinker\JobModule\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Notifications\Concerns\JobModuleNotification;
use Thinker\JobModule\Support\Markdown;

/** Tells the owner their listing went live ($live = true) or was unpublished. */
class ListingPublicationChanged extends Notification implements ShouldQueue
{
    use JobModuleNotification;

    public function __construct(public JobListing $listing, public bool $live) {}

    protected function editUrl(): ?string
    {
        $pattern = config('job-module.edit_url');

        return $pattern ? str_replace('{id}', (string) $this->listing->getKey(), $pattern) : null;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = Markdown::escape($this->listing->title);

        if ($this->live) {
            $mail = $this->newMail()
                ->subject('Your listing is live: '.$this->listing->title)
                ->greeting('Your listing is live')
                ->line("**{$title}** was approved and is now visible to the public.");

            if ($url = JobModule::listingUrl($this->listing)) {
                $mail->action('View listing', $url);
            }
            if ($inbox = JobModule::inboxUrl($this->listing)) {
                $mail->line('Applications will appear in your inbox: '.$inbox);
            }

            return $mail;
        }

        $mail = $this->newMail()
            ->subject('Your listing was unpublished: '.$this->listing->title)
            ->greeting('Your listing was unpublished')
            ->line("An admin unpublished **{$title}**. It is no longer visible to the public. Applications already received are kept.")
            ->line('Edit and save the listing to submit it for review again.');

        if ($url = $this->editUrl()) {
            $mail->action('Edit listing', $url);
        }

        return $mail;
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return $this->live
            ? $this->databasePayload('Your listing is live', $this->listing->title, JobModule::listingUrl($this->listing), 'success')
            : $this->databasePayload('Your listing was unpublished', $this->listing->title, $this->editUrl(), 'danger');
    }
}
