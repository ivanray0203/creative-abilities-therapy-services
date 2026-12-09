<?php

namespace App\Services;

use App\Mail\CareerApplicationDeclinedMail;
use App\Mail\CareerApplicationHiredMail;
use App\Mail\CareerApplicationInterviewRescheduledMail;
use App\Mail\CareerApplicationInterviewScheduledMail;
use App\Mail\CareerApplicationUnderReviewMail;
use App\Mail\LoginCredentialsMail;
use App\Mail\OnboardingSubmittedAdminNotification;
use App\Models\Application;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Candidate-facing emails for the hiring pipeline.
 *
 * Before this, an applicant heard nothing between the submission receipt and
 * an offer letter — interviews were booked and applications declined in
 * silence. Every pipeline transition now reaches the candidate: onboarding
 * carries their login credentials and the documents to upload, and the hire
 * confirms the portal is fully open.
 *
 * Mirrors SessionNotifier: each mailable is `ShouldQueue`, and each send is
 * wrapped so a queue or transport failure cannot turn a saved status change
 * into a failed request.
 */
class ApplicationNotifier
{
    public static function underReview(Application $application): void
    {
        self::send($application, new CareerApplicationUnderReviewMail($application));
    }

    public static function interviewScheduled(Application $application): void
    {
        self::send($application, new CareerApplicationInterviewScheduledMail($application));
    }

    public static function interviewRescheduled(Application $application, ?string $previousSchedule): void
    {
        self::send($application, new CareerApplicationInterviewRescheduledMail($application, $previousSchedule));
    }

    public static function declined(Application $application): void
    {
        self::send($application, new CareerApplicationDeclinedMail($application));
    }

    /**
     * Login details plus the document checklist. `$rawPassword` is null
     * when the candidate's email already had an account.
     */
    public static function onboardingStarted(Application $application, ?string $rawPassword): void
    {
        self::send($application, new LoginCredentialsMail(
            $application->first_name,
            $application->email,
            $rawPassword,
            $application->requiredDocuments(),
        ));
    }

    public static function hired(Application $application): void
    {
        self::send($application, new CareerApplicationHiredMail($application));
    }

    /**
     * The one admin-facing alert here: the candidate has handed in every
     * onboarding document and their SIN. Goes to the active admins who get
     * new-application emails, the same people who hear about offers.
     */
    public static function onboardingSubmitted(Application $application): void
    {
        $adminEmails = User::query()
            ->role('admin')
            ->where('is_active', true)
            ->where('new_applications', true)
            ->pluck('email');

        if ($adminEmails->isEmpty()) {
            return;
        }

        try {
            Mail::to($adminEmails)->send(new OnboardingSubmittedAdminNotification($application, $application->requiredDocuments()));
        } catch (\Throwable $exception) {
            Log::error('Failed to queue an onboarding submitted notification.', [
                'application_id' => $application->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private static function send(Application $application, Mailable $mailable): void
    {
        if (blank($application->email)) {
            return;
        }

        try {
            Mail::to($application->email)->send($mailable);
        } catch (\Throwable $exception) {
            Log::error('Failed to queue a career application notification.', [
                'application_id' => $application->id,
                'mailable' => $mailable::class,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
