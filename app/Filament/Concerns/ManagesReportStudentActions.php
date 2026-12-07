<?php

namespace App\Filament\Concerns;

use App\Models\Enrollment;
use Filament\Notifications\Notification;

trait ManagesReportStudentActions
{
    public string $instructorNarrative = '';

    public ?int $dropEnrollmentId = null;

    public string $dropDate = '';

    public string $dropReason = '';

    public bool $showDropModal = false;

    public function updatedSelectedStudentId(): void
    {
        $this->syncNarrativeFromEnrollment();
    }

    public function updatedSelectedCourseId(): void
    {
        $this->syncNarrativeFromEnrollment();
    }

    public function syncNarrativeFromEnrollment(): void
    {
        $enrollment = $this->resolveActiveNarrativeEnrollment();
        $this->instructorNarrative = (string) ($enrollment?->instructor_narrative ?? '');
    }

    public function saveNarrative(): void
    {
        $enrollment = $this->resolveActiveNarrativeEnrollment();
        if (! $enrollment) {
            Notification::make()
                ->title('Select a student with an enrolled course to save narrative.')
                ->warning()
                ->send();

            return;
        }

        $enrollment->update([
            'instructor_narrative' => filled($this->instructorNarrative) ? trim($this->instructorNarrative) : null,
        ]);

        Notification::make()
            ->title('Instructor narrative saved to student dossier.')
            ->success()
            ->send();
    }

    public function openDropModal(int $enrollmentId): void
    {
        $enrollment = Enrollment::with(['user', 'course'])->find($enrollmentId);
        if (! $enrollment) {
            return;
        }

        $this->dropEnrollmentId = $enrollment->id;
        $this->dropDate = ($enrollment->dropped_at ?? now())->format('Y-m-d');
        $this->dropReason = (string) ($enrollment->drop_reason ?? '');
        $this->showDropModal = true;
    }

    public function closeDropModal(): void
    {
        $this->showDropModal = false;
        $this->dropEnrollmentId = null;
        $this->dropDate = '';
        $this->dropReason = '';
    }

    public function confirmDropStudent(): void
    {
        $this->validate([
            'dropEnrollmentId' => ['required', 'integer', 'exists:enrollments,id'],
            'dropDate' => ['required', 'date'],
            'dropReason' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'dropDate.required' => 'Please select the date the student is being dropped.',
            'dropReason.required' => 'Please enter instructor comments explaining why the student is being dropped.',
        ]);

        $enrollment = Enrollment::with(['user', 'course'])->find($this->dropEnrollmentId);
        if (! $enrollment) {
            $this->closeDropModal();

            return;
        }

        $enrollment->markAsDropped(auth()->user(), $this->dropReason, $this->dropDate);

        $this->closeDropModal();

        Notification::make()
            ->title(($enrollment->user?->name ?? 'Student') . ' dropped from ' . ($enrollment->course?->title ?? 'course') . '.')
            ->body('Instructor comments saved and will appear on student and cohort reports.')
            ->warning()
            ->send();
    }

    public function reinstateStudentEnrollment(int $enrollmentId): void
    {
        $enrollment = Enrollment::with(['user', 'course'])->find($enrollmentId);
        if (! $enrollment) {
            return;
        }

        $enrollment->reinstate();

        Notification::make()
            ->title(($enrollment->user?->name ?? 'Student') . ' re-instated.')
            ->success()
            ->send();
    }

    protected function persistNarrativeIfPossible(): void
    {
        $enrollment = $this->resolveActiveNarrativeEnrollment();
        if ($enrollment && $this->instructorNarrative !== (string) ($enrollment->instructor_narrative ?? '')) {
            $enrollment->update([
                'instructor_narrative' => filled($this->instructorNarrative) ? trim($this->instructorNarrative) : null,
            ]);
        }
    }

    protected function resolveActiveNarrativeEnrollment(): ?Enrollment
    {
        if (! $this->selectedStudentId) {
            return null;
        }

        $query = Enrollment::query()->where('user_id', $this->selectedStudentId);
        if ($this->selectedCourseId) {
            $query->where('course_id', $this->selectedCourseId);
        }

        return $query->first();
    }
}
