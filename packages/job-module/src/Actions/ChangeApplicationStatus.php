<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Events\ApplicationStatusChanged;
use Thinker\JobModule\Models\JobApplication;

/**
 * Set an application's status (any status from any status), optionally its private notes and
 * interview rounds. An applicant email is due when:
 *  - the reviewer left "notify" on, and
 *  - the new status is not "submitted", and
 *  - the status changed, or the interview schedule changed while at Interview.
 */
class ChangeApplicationStatus
{
    public function __construct(protected ScheduleInterviews $scheduleInterviews) {}

    /**
     * @param  array{reviewer_notes?: string|null, notify_applicant?: bool, interview_rounds?: array<int, array<string, mixed>>|null}  $options
     * @return array{status_changed: bool, schedule_changed: bool, notified: bool}
     */
    public function handle(JobApplication $application, ApplicationStatus|string $status, ?Authenticatable $actor = null, array $options = []): array
    {
        $status = $status instanceof ApplicationStatus ? $status : ApplicationStatus::from($status);
        $previous = $application->status;
        $notify = (bool) ($options['notify_applicant'] ?? true);

        $result = DB::transaction(function () use ($application, $status, $previous, $notify, $actor, $options): array {
            $beforeSignature = $application->interviewSignature();

            if (array_key_exists('interview_rounds', $options) && $options['interview_rounds'] !== null) {
                $this->scheduleInterviews->handle($application, (array) $options['interview_rounds']);
            }

            $statusChanged = $previous !== $status;
            $scheduleChanged = $status === ApplicationStatus::Interview
                && $application->interviewSignature() !== $beforeSignature
                && $application->interviewRounds()->exists();

            $application->status = $status;
            if (array_key_exists('reviewer_notes', $options)) {
                $application->reviewer_notes = $options['reviewer_notes'];
            }
            if ($statusChanged) {
                $application->reviewed_at = now();
            }
            $application->save();

            $shouldNotify = $notify
                && $status !== ApplicationStatus::Submitted
                && ($statusChanged || $scheduleChanged);

            if ($statusChanged || $scheduleChanged) {
                $application->statusEvents()->create([
                    'from_status' => $previous?->value,
                    'to_status' => $status->value,
                    'actor_id' => $actor?->getAuthIdentifier(),
                    'notified' => $shouldNotify,
                ]);
            }

            return ['status_changed' => $statusChanged, 'schedule_changed' => $scheduleChanged, 'notified' => $shouldNotify];
        });

        if ($result['status_changed'] || $result['schedule_changed']) {
            ApplicationStatusChanged::dispatch(
                $application->fresh(['listing', 'interviewRounds']) ?? $application,
                $previous,
                $result['schedule_changed'],
                $result['notified'],
                $actor,
            );
        }

        return $result;
    }
}
