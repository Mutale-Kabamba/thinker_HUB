<?php

namespace App\Services;

use App\Mail\HubApplicationStatusUpdatedMail;
use App\Models\HubOpportunityApplication;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Facades\Log;

/**
 * Emails an applicant after an employer/admin changes their application status,
 * or changes the interview schedule while the status stays "interview".
 */
class HubApplicationStatusNotifier
{
    /**
     * Whether this change is worth telling the applicant about.
     *
     * @param  array<string, mixed>|null  $previousInterview
     */
    public static function shouldNotify(HubOpportunityApplication $application, ?string $previousStatus, ?array $previousInterview): bool
    {
        $status = (string) $application->status;

        if ($status === 'submitted') {
            return false;
        }

        if ($status !== $previousStatus) {
            return true;
        }

        return $status === 'interview' && static::isScheduleChange($application, $previousStatus, $previousInterview);
    }

    /**
     * @param  array<string, mixed>|null  $previousInterview
     */
    public static function isScheduleChange(HubOpportunityApplication $application, ?string $previousStatus, ?array $previousInterview): bool
    {
        return $application->status === 'interview'
            && $previousStatus === 'interview'
            && ($application->interview_details ?? null) != $previousInterview;
    }

    /**
     * Send the update (if warranted). Returns true when the email was sent.
     *
     * @param  array<string, mixed>|null  $previousInterview
     */
    public static function notify(HubOpportunityApplication $application, ?string $previousStatus, ?array $previousInterview): bool
    {
        if (! static::shouldNotify($application, $previousStatus, $previousInterview)) {
            return false;
        }

        $application->loadMissing(['post.author', 'user']);
        $post = $application->post;
        if (! $post) {
            return false;
        }

        $isScheduleUpdate = static::isScheduleChange($application, $previousStatus, $previousInterview);

        $sent = HubApplicationMailer::send(
            (string) $application->applicant_email,
            new HubApplicationStatusUpdatedMail($application, $post, $previousStatus, $isScheduleUpdate),
            'applicant-status-update',
            (string) $application->reference_code,
        );

        // Applicants who were signed in when they applied also get an in-app (bell) notification.
        if ($application->user) {
            try {
                $label = HubOpportunityApplication::STATUSES[$application->status] ?? ucfirst((string) $application->status);

                FilamentNotification::make()
                    ->title($isScheduleUpdate ? 'Interview schedule updated' : "Application update: {$label}")
                    ->body($post->title . ' (' . $application->reference_code . ')')
                    ->icon('heroicon-o-briefcase')
                    ->actions([
                        Action::make('track')
                            ->label('Track application')
                            ->url(url('/hub?track=' . $application->reference_code))
                            ->markAsRead(),
                    ])
                    ->sendToDatabase($application->user);
            } catch (\Throwable $e) {
                Log::warning("Hub application bell notification failed ({$application->reference_code}): {$e->getMessage()}");
            }
        }

        return $sent;
    }
}
