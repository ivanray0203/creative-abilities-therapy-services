<?php

namespace App\Mail;

use App\Models\Application;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tells the admins a candidate has handed in every onboarding document and
 * their SIN, so they can review the files and hire. Carries only the
 * document names; the files and the SIN stay in the portal.
 */
class OnboardingSubmittedAdminNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, string>  $documents  The required document types now on file.
     */
    public function __construct(
        public readonly Application $application,
        public readonly array $documents,
    ) {}

    public function envelope(): Envelope
    {
        $name = trim("{$this->application->first_name} {$this->application->last_name}");

        return new Envelope(
            subject: "Onboarding documents submitted - {$name}",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.onboarding-submitted-admin-notification');
    }
}
