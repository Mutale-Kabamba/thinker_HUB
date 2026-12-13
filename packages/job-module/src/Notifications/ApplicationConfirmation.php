<?php

namespace Thinker\JobModule\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Notifications\Concerns\JobModuleNotification;
use Thinker\JobModule\Support\Markdown;

/** To the applicant, with their reference code. Email only. */
class ApplicationConfirmation extends Notification implements ShouldQueue
{
    use JobModuleNotification;

    public function __construct(public JobApplication $application) {}

    protected function wantsDatabase(): bool
    {
        return false;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->application;
        $listing = $a->listing;

        $mail = $this->newMail()
            ->subject("Application received: {$listing->title} ({$a->reference_code})")
            ->greeting('Hi '.Markdown::escape($a->applicant_name).',')
            ->line('Thank you for applying for **'.Markdown::escape($listing->title).'**'
                .($listing->organization ? ' at '.Markdown::escape($listing->organization) : '').'.')
            ->line('Your reference code is **'.$a->reference_code.'**. Keep it to track your application.');

        foreach ($a->displayAnswers() as $answer) {
            $mail->line('**'.Markdown::escape($answer['label']).':** '.Markdown::escape($answer['display'] !== '' ? $answer['display'] : '—'));
        }

        $documents = $a->documents()->get();
        if ($documents->isNotEmpty()) {
            $mail->line('**Files uploaded:** '.Markdown::escape($documents->map(fn ($d) => $d->original_name)->implode(', ')));
        }

        if ($url = JobModule::trackingUrl($a->reference_code)) {
            $mail->action('Track your application', $url);
        }

        return $mail->line('We will email you when the status of your application changes.');
    }
}
