<?php

namespace App\Mail;

use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells an applicant their hub opportunity application status changed
 * (or their interview schedule was updated). Reviewer notes are never included.
 */
class HubApplicationStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public HubOpportunityApplication $application,
        public HubPost $post,
        public ?string $previousStatus = null,
        public bool $isScheduleUpdate = false,
    ) {
    }

    public function statusLabel(): string
    {
        return HubOpportunityApplication::STATUSES[$this->application->status] ?? ucfirst((string) $this->application->status);
    }

    public function envelope(): Envelope
    {
        $extra = is_array($this->post->extra) ? $this->post->extra : [];
        $replyEmail = trim((string) ($extra['notification_email'] ?? ''))
            ?: trim((string) ($this->post->author?->email ?? ''))
            ?: trim((string) config('mail.contact_to', config('mail.from.address', '')));
        $replyName = (string) ($extra['provider'] ?? ($this->post->author?->company ?: ($this->post->author?->name ?? 'think.er HUB')));

        $what = $this->isScheduleUpdate ? 'Interview schedule updated' : $this->statusLabel();

        return new Envelope(
            subject: 'Application Update: ' . $this->post->title . ' (' . $this->application->reference_code . ') – ' . $what,
            replyTo: filter_var($replyEmail, FILTER_VALIDATE_EMAIL)
                ? [new Address($replyEmail, $replyName)]
                : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hub-application-status-updated',
            text: 'emails.hub-application-status-updated-text',
            with: [
                'statusLabel' => $this->statusLabel(),
                'schedule' => $this->application->status === 'interview'
                    ? $this->application->formattedInterviewSchedule()
                    : null,
                'trackUrl' => url('/hub?track=' . $this->application->reference_code),
            ],
        );
    }
}
