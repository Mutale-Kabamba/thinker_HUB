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

class HubApplicationSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public HubOpportunityApplication $application,
        public HubPost $post,
    ) {
    }

    public function envelope(): Envelope
    {
        $extra = is_array($this->post->extra) ? $this->post->extra : [];
        $replyEmail = trim((string) ($extra['notification_email'] ?? ''))
            ?: trim((string) ($this->post->author?->email ?? ''))
            ?: trim((string) config('mail.contact_to', config('mail.from.address', '')));
        $replyName = (string) ($extra['provider'] ?? ($this->post->author?->company ?: ($this->post->author?->name ?? 'think.er HUB')));

        return new Envelope(
            subject: 'Application Received: ' . $this->post->title . ' (' . $this->application->reference_code . ')',
            replyTo: filter_var($replyEmail, FILTER_VALIDATE_EMAIL)
                ? [new Address($replyEmail, $replyName)]
                : [],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hub-application-submitted',
            text: 'emails.hub-application-submitted-text',
        );
    }
}
