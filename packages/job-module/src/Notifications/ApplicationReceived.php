<?php

namespace Thinker\JobModule\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Notifications\Concerns\JobModuleNotification;
use Thinker\JobModule\Support\Markdown;

/** To the employer (the listing's notification address or the owner). Email only. */
class ApplicationReceived extends Notification implements ShouldQueue
{
    use JobModuleNotification;

    public function __construct(public JobApplication $application, public bool $duplicate = false) {}

    protected function wantsDatabase(): bool
    {
        return false;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->application;
        $listing = $a->listing;

        $mail = $this->newMail()
            ->subject("New application: {$listing->title} ({$a->reference_code})")
            ->replyTo($a->applicant_email, $a->applicant_name)
            ->greeting('New application received')
            ->line('**Listing:** '.Markdown::escape($listing->title))
            ->line('**Reference:** '.$a->reference_code)
            ->line('**Applicant:** '.Markdown::escape($a->applicant_name).' · '.Markdown::escape($a->applicant_email)
                .($a->applicant_phone ? ' · '.Markdown::escape($a->applicant_phone) : ''));

        if ($this->duplicate) {
            $mail->line('_Note: this email address has applied to this listing before._');
        }

        foreach ($a->displayAnswers() as $answer) {
            $mail->line('**'.Markdown::escape($answer['label']).':** '.Markdown::escape($answer['display'] !== '' ? $answer['display'] : '—'));
        }

        $documents = $a->documents()->get();
        if ($documents->isNotEmpty()) {
            $mail->line('**Documents:** '.Markdown::escape($documents->map(fn ($d) => $d->label.' ('.$d->original_name.')')->implode(', ')));
        }

        if ($url = JobModule::inboxUrl($listing)) {
            $mail->action('Open applicant inbox', $url);
        }

        return $mail;
    }
}
