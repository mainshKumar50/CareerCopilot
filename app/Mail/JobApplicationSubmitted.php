<?php

namespace App\Mail;

use App\Models\JobApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class JobApplicationSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public JobApplication $jobApplication,
        public bool $adminNotification = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->adminNotification
                ? 'A CareerPilot user tracked a job application'
                : 'Your job application was saved',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.job-application-submitted',
        );
    }
}
