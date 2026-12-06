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

class NewHubApplicationAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public HubOpportunityApplication $application,
        public HubPost $post,
        public string $inboxUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New Application (' . $this->application->reference_code . '): ' . $this->post->title . ' — ' . $this->application->applicant_name,
            replyTo: [new Address($this->application->applicant_email, $this->application->applicant_name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.hub-application-alert',
            text: 'emails.hub-application-alert-text',
        );
    }
}
