<?php

namespace Thinker\JobModule\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Notifications\Concerns\JobModuleNotification;

/**
 * To the applicant. Never includes reviewer notes. Reply-to is the employer.
 * $channels lets the listener send mail to the applicant's address and in-app to their account separately.
 */
class ApplicationStatusUpdated extends Notification implements ShouldQueue
{
    use JobModuleNotification;

    /** @param array<int, string> $channels */
    public function __construct(
        public JobApplication $application,
        public bool $scheduleUpdate = false,
        public array $channels = ['mail'],
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    public static function message(ApplicationStatus $status, bool $scheduleUpdate = false): string
    {
        if ($scheduleUpdate) {
            return 'Your interview schedule has been updated. The latest details are below.';
        }

        return match ($status) {
            ApplicationStatus::UnderReview => 'Your application is now being reviewed by the employer.',
            ApplicationStatus::Shortlisted => 'Congratulations! You have been shortlisted. The employer will be in touch with the next steps.',
            ApplicationStatus::Interview => 'Great news: you have been invited to interview. Your interview details are below.',
            ApplicationStatus::Accepted => 'Congratulations! Your application has been successful. The employer will contact you directly with the next steps.',
            ApplicationStatus::Rejected => 'Thank you for applying. After careful consideration, the employer has decided not to move forward with your application at this time.',
            default => 'There is an update on your application.',
        };
    }

    public function subjectLine(): string
    {
        $a = $this->application;
        $label = $this->scheduleUpdate ? 'Interview schedule updated' : $a->status->label();

        return "Application Update: {$a->listing->title} ({$a->reference_code}) – {$label}";
    }

    public function toMail(object $notifiable): MailMessage
    {
        $a = $this->application;
        $listing = $a->listing;
        $mail = $this->newMail()->subject($this->subjectLine());

        $owner = $listing->owner;
        $replyTo = $listing->notification_email ?: ($owner->email ?? null);
        if ($replyTo) {
            $mail->replyTo($replyTo, $listing->organization ?: null);
        }

        return $mail->markdown('job-module::emails.status-updated', [
            'application' => $a,
            'listing' => $listing,
            'message' => self::message($a->status, $this->scheduleUpdate),
            'rounds' => $a->status === ApplicationStatus::Interview ? $a->interviewRounds()->get() : collect(),
            'trackingUrl' => JobModule::trackingUrl($a->reference_code),
        ]);
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $a = $this->application;

        return $this->databasePayload(
            $this->scheduleUpdate ? 'Interview schedule updated' : 'Application '.strtolower($a->status->label()),
            $a->listing->title.' ('.$a->reference_code.')',
            JobModule::trackingUrl($a->reference_code),
            $a->status === ApplicationStatus::Rejected ? 'danger' : 'info',
        );
    }
}
