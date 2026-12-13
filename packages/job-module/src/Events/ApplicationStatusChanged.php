<?php

namespace Thinker\JobModule\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Models\JobApplication;

/**
 * Fired when the status changed, or interview details changed at the Interview stage.
 * $notifyApplicant is already resolved: true only when the reviewer left email on and an email is due.
 */
class ApplicationStatusChanged
{
    use Dispatchable;

    public function __construct(
        public readonly JobApplication $application,
        public readonly ?ApplicationStatus $previousStatus,
        public readonly bool $scheduleChanged,
        public readonly bool $notifyApplicant,
        public readonly mixed $actor = null,
    ) {}

    public function isScheduleUpdateOnly(): bool
    {
        return $this->previousStatus === $this->application->status && $this->scheduleChanged;
    }
}
