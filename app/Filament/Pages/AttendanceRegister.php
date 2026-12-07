<?php

namespace App\Filament\Pages;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseIntake;
use App\Models\CourseSession;
use App\Models\User;
use App\Services\AttendanceService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceRegister extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'ACADEMICS & CONTENT';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Attendance Register';

    protected static ?string $title = 'Attendance Register';

    protected string $view = 'filament.pages.attendance-register';

    public ?int $selectedSessionId = null;

    public ?int $filterCourseId = null;

    public ?int $filterIntakeId = null;

    public string $sessionDateFilter = 'all'; // 'all', 'today', 'upcoming', 'past'

    public string $sessionSearch = '';

    public string $searchStudent = '';

    public string $statusFilter = 'all'; // 'all', 'present', 'absent', 'late', 'apology'

    public string $viewMode = 'register'; // 'register', 'overview', 'harmonize'

    public ?int $harmonizeStudentId = null;

    public string $harmonizeStudentSearch = '';

    public string $harmonizeDateRange = 'to_date'; // 'to_date', 'absent_or_unmarked', 'all'

    /** @var array<int, int|string> */
    public array $selectedHarmonizeSessionIds = [];

    public string $harmonizeBulkStatus = 'present';

    public string $harmonizeBulkNotes = '';

    public bool $harmonizeApplyNotes = true;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public function mount(): void
    {
        $requestedSessionId = request()->query('session_id');

        if ($requestedSessionId) {
            $session = $this->getBaseSessionsQuery()->find($requestedSessionId);
            if ($session) {
                $this->selectSession((int) $requestedSessionId);

                return;
            }
        }

        $defaultSession = $this->getDefaultSession();
        if ($defaultSession) {
            $this->selectSession($defaultSession->id);
        } else {
            $this->viewMode = 'overview';
        }
    }

    protected function getBaseSessionsQuery(): Builder
    {
        return CourseSession::query();
    }

    public function getAvailableCourses(): Collection
    {
        return Course::query()
            ->where('is_active', true)
            ->orderBy('title')
            ->get();
    }

    public function getAvailableIntakes(): Collection
    {
        if (! $this->filterCourseId) {
            return CourseIntake::query()->where('status', '!=', CourseIntake::STATUS_ARCHIVED)->orderBy('name')->get();
        }

        return CourseIntake::query()
            ->where('course_id', $this->filterCourseId)
            ->where('status', '!=', CourseIntake::STATUS_ARCHIVED)
            ->orderBy('name')
            ->get();
    }

    public function getDefaultSession(): ?CourseSession
    {
        // Try today's sessions first
        $today = Carbon::today();
        $session = $this->getBaseSessionsQuery()
            ->where('session_date', '>=', $today)
            ->orderBy('session_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->first();

        if ($session) {
            return $session;
        }

        // Otherwise latest completed/past session
        return $this->getBaseSessionsQuery()
            ->orderBy('session_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->first();
    }

    public function selectSession(int $sessionId): void
    {
        $session = $this->getBaseSessionsQuery()->with(['course', 'intake', 'instructor'])->find($sessionId);

        if (! $session) {
            Notification::make()->title('Session not found or inaccessible.')->danger()->send();

            return;
        }

        $this->selectedSessionId = $session->id;
        $this->filterCourseId = $session->course_id;
        $this->filterIntakeId = $session->course_intake_id;
        $this->viewMode = 'register';

        // Automatically sync roster idempotently on selection
        app(AttendanceService::class)->syncSessionRoster($session);
    }

    public function setViewMode(string $mode): void
    {
        $this->viewMode = $mode;
    }

    public function getSelectedSessionProperty(): ?CourseSession
    {
        if (! $this->selectedSessionId) {
            return null;
        }

        return $this->getBaseSessionsQuery()
            ->with(['course', 'intake', 'instructor'])
            ->find($this->selectedSessionId);
    }

    public function syncRoster(): void
    {
        $session = $this->selectedSession;

        if (! $session) {
            Notification::make()->title('No active session selected.')->warning()->send();

            return;
        }

        $result = app(AttendanceService::class)->syncSessionRoster($session);

        Notification::make()
            ->title('Roster Synchronized')
            ->body("{$result['total_eligible']} students ready ({$result['newly_created']} added to register).")
            ->success()
            ->send();
    }

    public function markStatus(int $attendanceId, string $status): void
    {
        $session = $this->selectedSession;
        if (! $session) {
            return;
        }

        try {
            $attendance = Attendance::where('course_session_id', $session->id)->findOrFail($attendanceId);
            app(AttendanceService::class)->markAttendance($attendance->id, $status);

            // Sync session as completed on register marking
            $session->syncAsCompleted();

            Notification::make()
                ->title('Attendance updated')
                ->body(($attendance->student?->name ?? 'Student') . ' marked as ' . ucfirst($status) . '.')
                ->success()
                ->duration(2500)
                ->send();
        } catch (\Throwable $e) {
            report($e);
            Notification::make()
                ->title('Failed to update attendance')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function updateNote(int $attendanceId, string $notes): void
    {
        $session = $this->selectedSession;
        if (! $session) {
            return;
        }

        try {
            $attendance = Attendance::where('course_session_id', $session->id)->findOrFail($attendanceId);
            $attendance->update(['notes' => trim($notes) ?: null]);

            Notification::make()
                ->title('Note saved')
                ->success()
                ->duration(2000)
                ->send();
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Failed to save note')->danger()->send();
        }
    }

    public function markAll(string $status): void
    {
        $session = $this->selectedSession;
        if (! $session) {
            return;
        }

        $count = app(AttendanceService::class)->markBatchAttendance($session, $status);

        // Sync session as completed on batch register marking
        $session->syncAsCompleted();

        Notification::make()
            ->title("All students marked as " . ucfirst($status))
            ->body("{$count} attendance records updated.")
            ->success()
            ->send();
    }

    public function completeSession(): void
    {
        $session = $this->selectedSession;
        if (! $session) {
            Notification::make()->title('No active session selected.')->warning()->send();

            return;
        }

        $session->syncAsCompleted();

        Notification::make()
            ->title('Session Completed')
            ->body("'{$session->title}' has been marked as completed on the attendance register.")
            ->success()
            ->send();
    }

    public function getRegisterRecordsProperty(): Collection
    {
        $session = $this->selectedSession;
        if (! $session) {
            return collect();
        }

        $query = Attendance::query()
            ->with(['student'])
            ->where('course_session_id', $session->id)
            ->join('users', 'attendances.user_id', '=', 'users.id')
            ->where('users.is_active', true)
            ->whereNotIn('users.email', User::TEST_STUDENT_EMAILS)
            ->where(function ($q) {
                $q->where('users.name', 'not like', '%bwalya mutale%')
                    ->orWhere('users.email', 'not like', '%zcuniversity%');
            })
            ->select('attendances.*');

        if ($this->statusFilter !== 'all') {
            $query->where('attendances.status', $this->statusFilter);
        }

        if (filled($this->searchStudent)) {
            $term = '%' . trim($this->searchStudent) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('users.name', 'like', $term)
                  ->orWhere('users.email', 'like', $term);
            });
        }

        return $query->orderBy('users.name', 'asc')->get();
    }

    public function getAttendanceSummaryProperty(): array
    {
        $session = $this->selectedSession;
        if (! $session) {
            return [
                'total' => 0,
                'present' => 0,
                'absent' => 0,
                'late' => 0,
                'apology' => 0,
                'attended_total' => 0,
                'attendance_rate' => 0,
                'marked_count' => 0,
            ];
        }

        return app(AttendanceService::class)->getSessionAttendanceSummary($session);
    }

    public function getSessionsListProperty(): Collection
    {
        $query = $this->getBaseSessionsQuery()
            ->with(['course', 'intake', 'instructor'])
            ->withCount(['attendances' => fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('is_active', true)->withoutTestStudents())]);

        if ($this->filterCourseId) {
            $query->where('course_id', $this->filterCourseId);
        }

        if ($this->filterIntakeId) {
            $query->where('course_intake_id', $this->filterIntakeId);
        }

        if (filled($this->sessionSearch)) {
            $term = '%' . trim($this->sessionSearch) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                  ->orWhereHas('course', fn ($cq) => $cq->where('title', 'like', $term)->orWhere('code', 'like', $term));
            });
        }

        $today = Carbon::today();
        if ($this->sessionDateFilter === 'today') {
            $query->whereDate('session_date', $today);
        } elseif ($this->sessionDateFilter === 'upcoming') {
            $query->where('session_date', '>=', $today);
        } elseif ($this->sessionDateFilter === 'past') {
            $query->where('session_date', '<', $today);
        }

        return $query->orderBy('session_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->limit(100)
            ->get();
    }

    public function exportExcel(): ?StreamedResponse
    {
        $session = $this->selectedSession;
        if (! $session) {
            Notification::make()->title('Please select a session to export.')->warning()->send();

            return null;
        }

        return app(AttendanceService::class)->exportSessionExcel($session);
    }

    public function exportPdf()
    {
        return $this->exportSchedulePdf();
    }

    public function exportSchedulePdf()
    {
        $session = $this->selectedSession;
        $course = $session ? $session->course : ($this->filterCourseId ? Course::find($this->filterCourseId) : null);

        if (! $course && ! $session) {
            Notification::make()->title('Please select a session or course to export.')->warning()->send();

            return null;
        }

        $targetCourse = $course ?: $session->course;
        $intakeId = $session ? $session->course_intake_id : $this->filterIntakeId;

        try {
            $pdf = app(AttendanceService::class)->exportScheduleRegisterPdf($targetCourse, $intakeId);
            $cleanTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $targetCourse->title);
            $filename = "Attendance_Schedule_Register_{$cleanTitle}_" . date('Ymd') . '.pdf';

            return response()->streamDownload(
                fn () => print($pdf->output()),
                $filename,
                ['Content-Type' => 'application/pdf']
            );
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Failed to generate Schedule Register PDF')->body($e->getMessage())->danger()->send();

            return null;
        }
    }

    public function exportSingleSessionPdf()
    {
        $session = $this->selectedSession;
        if (! $session) {
            Notification::make()->title('Please select a session to export.')->warning()->send();

            return null;
        }

        try {
            $pdf = app(AttendanceService::class)->exportSessionPdf($session);
            $cleanTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $session->title ?: 'Session');
            $filename = "Attendance_Session_Sheet_{$cleanTitle}_" . date('Ymd') . '.pdf';

            return response()->streamDownload(
                fn () => print($pdf->output()),
                $filename,
                ['Content-Type' => 'application/pdf']
            );
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Failed to generate PDF')->body($e->getMessage())->danger()->send();

            return null;
        }
    }

    public function exportCourseCumulativeExcel(): ?StreamedResponse
    {
        if (! $this->filterCourseId) {
            Notification::make()->title('Please select a course to export cumulative attendance.')->warning()->send();

            return null;
        }

        $course = Course::find($this->filterCourseId);
        if (! $course) {
            return null;
        }

        return app(AttendanceService::class)->exportCourseCumulativeExcel($course, $this->filterIntakeId);
    }

    public function exportCourseCumulativePdf()
    {
        return $this->exportSchedulePdf();
    }

    public function openStudentHarmonizer(int $studentId): void
    {
        $this->harmonizeStudentId = $studentId;
        $this->selectedHarmonizeSessionIds = [];
        $this->viewMode = 'harmonize';
    }

    public function updatedHarmonizeStudentId(): void
    {
        $this->selectedHarmonizeSessionIds = [];
    }

    public function updatedFilterCourseId(): void
    {
        $this->selectedHarmonizeSessionIds = [];
    }

    public function updatedFilterIntakeId(): void
    {
        $this->selectedHarmonizeSessionIds = [];
    }

    public function updatedHarmonizeDateRange(): void
    {
        $this->selectedHarmonizeSessionIds = [];
    }

    public function getHarmonizerStudentsProperty(): Collection
    {
        $availableCourseIds = $this->getAvailableCourses()->pluck('id')->all();
        if ($availableCourseIds === []) {
            return collect();
        }

        $targetCourseIds = ($this->filterCourseId && in_array($this->filterCourseId, $availableCourseIds, true))
            ? [$this->filterCourseId]
            : $availableCourseIds;

        return User::query()
            ->where('role', 'student')
            ->where('is_active', true)
            ->withoutTestStudents()
            ->whereHas('enrollments', function (Builder $q) use ($targetCourseIds): void {
                $q->whereIn('course_id', $targetCourseIds);
                if ($this->filterIntakeId) {
                    $q->where('course_intake_id', $this->filterIntakeId);
                }
            })
            ->when(filled($this->harmonizeStudentSearch), function (Builder $q): void {
                $term = '%' . trim($this->harmonizeStudentSearch) . '%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->orderBy('name')
            ->get();
    }

    public function getHarmonizerStudentProperty(): ?User
    {
        if (! $this->harmonizeStudentId) {
            return null;
        }

        return User::query()
            ->where('is_active', true)
            ->withoutTestStudents()
            ->find($this->harmonizeStudentId);
    }

    public function getHarmonizerSessionsProperty(): Collection
    {
        $student = $this->harmonizerStudent;
        if (! $student) {
            return collect();
        }

        $enrolledCourseIds = $student->enrollments()->pluck('course_id')->all();
        $enrolledIntakeIds = $student->enrollments()->pluck('course_intake_id')->filter()->all();

        $query = $this->getBaseSessionsQuery()
            ->with(['course', 'intake', 'instructor'])
            ->where(function (Builder $q) use ($student, $enrolledCourseIds): void {
                $q->where('student_id', $student->id);
                if ($enrolledCourseIds !== []) {
                    $q->orWhereIn('course_id', $enrolledCourseIds);
                }
            });

        if ($this->filterCourseId) {
            $query->where('course_id', $this->filterCourseId);
        }

        if ($this->filterIntakeId) {
            $query->where('course_intake_id', $this->filterIntakeId);
        } elseif ($enrolledIntakeIds !== []) {
            $query->where(function (Builder $q) use ($enrolledIntakeIds): void {
                $q->whereNull('course_intake_id')
                    ->orWhereIn('course_intake_id', $enrolledIntakeIds);
            });
        }

        if ($this->harmonizeDateRange === 'to_date') {
            $query->whereDate('session_date', '<=', Carbon::today());
        }

        $sessions = $query->orderBy('session_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get();

        $attendances = Attendance::query()
            ->where('user_id', $student->id)
            ->whereIn('course_session_id', $sessions->pluck('id'))
            ->get()
            ->keyBy('course_session_id');

        $sessions->each(function (CourseSession $session) use ($attendances): void {
            $session->setAttribute('harmonize_attendance', $attendances->get($session->id));
        });

        if ($this->harmonizeDateRange === 'absent_or_unmarked') {
            $sessions = $sessions->filter(function (CourseSession $session): bool {
                if (strtolower((string) $session->status) === 'cancelled') {
                    return false;
                }

                $att = $session->getAttribute('harmonize_attendance');
                $status = strtolower(trim((string) ($att?->status ?? '')));

                return $status === '' || $status === Attendance::STATUS_ABSENT;
            })->values();
        }

        return $sessions;
    }

    public function getHarmonizerSummaryProperty(): array
    {
        $student = $this->harmonizerStudent;
        if (! $student) {
            return [
                'present' => 0,
                'late' => 0,
                'apology' => 0,
                'absent' => 0,
                'unmarked' => 0,
                'attended' => 0,
                'held_total' => 0,
                'full_scheduled_total' => 0,
                'attendance_rate' => 0,
            ];
        }

        $enrolledCourseIds = $student->enrollments()->pluck('course_id')->all();
        $enrolledIntakeIds = $student->enrollments()->pluck('course_intake_id')->filter()->all();

        $query = $this->getBaseSessionsQuery()
            ->where(function (Builder $q) use ($student, $enrolledCourseIds): void {
                $q->where('student_id', $student->id);
                if ($enrolledCourseIds !== []) {
                    $q->orWhereIn('course_id', $enrolledCourseIds);
                }
            });

        if ($this->filterCourseId) {
            $query->where('course_id', $this->filterCourseId);
        }

        if ($this->filterIntakeId) {
            $query->where('course_intake_id', $this->filterIntakeId);
        } elseif ($enrolledIntakeIds !== []) {
            $query->where(function (Builder $q) use ($enrolledIntakeIds): void {
                $q->whereNull('course_intake_id')
                    ->orWhereIn('course_intake_id', $enrolledIntakeIds);
            });
        }

        $allSessions = $query->get()->reject(fn (CourseSession $s): bool => strtolower((string) $s->status) === 'cancelled');
        $today = Carbon::today();
        $heldSessions = $allSessions->filter(fn (CourseSession $s): bool => $s->getEffectiveDate()->startOfDay()->lte($today));

        $attendances = Attendance::query()
            ->where('user_id', $student->id)
            ->whereIn('course_session_id', $heldSessions->pluck('id'))
            ->get()
            ->keyBy('course_session_id');

        $present = 0;
        $late = 0;
        $apology = 0;
        $absent = 0;
        $unmarked = 0;

        foreach ($heldSessions as $s) {
            $st = strtolower(trim((string) ($attendances->get($s->id)?->status ?? '')));
            if ($st === Attendance::STATUS_PRESENT) {
                $present++;
            } elseif ($st === Attendance::STATUS_LATE) {
                $late++;
            } elseif ($st === Attendance::STATUS_APOLOGY || $st === 'excused') {
                $apology++;
            } elseif ($st === Attendance::STATUS_ABSENT) {
                $absent++;
            } else {
                $unmarked++;
            }
        }

        $attended = $present + $late;
        $heldTotal = $heldSessions->count();
        $rate = $heldTotal > 0 ? (int) round(($attended / $heldTotal) * 100) : 100;

        return [
            'present' => $present,
            'late' => $late,
            'apology' => $apology,
            'absent' => $absent,
            'unmarked' => $unmarked,
            'attended' => $attended,
            'held_total' => $heldTotal,
            'full_scheduled_total' => $allSessions->count(),
            'attendance_rate' => $rate,
        ];
    }

    public function selectAllHarmonizerSessions(): void
    {
        $this->selectedHarmonizeSessionIds = $this->harmonizerSessions
            ->reject(fn (CourseSession $s): bool => strtolower((string) $s->status) === 'cancelled')
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();
    }

    public function selectAbsentOrUnmarkedHarmonizerSessions(): void
    {
        $this->selectedHarmonizeSessionIds = $this->harmonizerSessions
            ->filter(function (CourseSession $s): bool {
                if (strtolower((string) $s->status) === 'cancelled') {
                    return false;
                }

                $att = $s->getAttribute('harmonize_attendance');
                $st = strtolower(trim((string) ($att?->status ?? '')));

                return $st === '' || $st === Attendance::STATUS_ABSENT;
            })
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->values()
            ->all();
    }

    public function clearHarmonizerSelection(): void
    {
        $this->selectedHarmonizeSessionIds = [];
    }

    public function applyStudentHarmonization(): void
    {
        $student = $this->harmonizerStudent;
        if (! $student) {
            Notification::make()->title('Please select a student first.')->warning()->send();

            return;
        }

        $requestedIds = collect($this->selectedHarmonizeSessionIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($requestedIds === []) {
            Notification::make()->title('Select at least one session day to update.')->warning()->send();

            return;
        }

        $authorizedIds = $this->getBaseSessionsQuery()
            ->whereIn('id', $requestedIds)
            ->pluck('id')
            ->all();

        $statusToApply = trim($this->harmonizeBulkStatus) !== '' ? trim($this->harmonizeBulkStatus) : null;
        $shouldUpdateNotes = $this->harmonizeApplyNotes || filled($this->harmonizeBulkNotes);

        if ($statusToApply === null && ! $shouldUpdateNotes) {
            Notification::make()->title('Choose a status or comment update to apply.')->warning()->send();

            return;
        }

        $result = app(AttendanceService::class)->harmonizeStudentAttendance(
            studentId: $student->id,
            sessionIds: $authorizedIds,
            status: $statusToApply,
            notes: $this->harmonizeBulkNotes,
            updateNotes: $shouldUpdateNotes
        );

        $this->selectedHarmonizeSessionIds = [];

        Notification::make()
            ->title("Harmonized {$result['updated']} session(s) for {$student->name}")
            ->body(($statusToApply ? 'Status set to ' . ucfirst($statusToApply) . '. ' : '') . ($shouldUpdateNotes ? 'Comments updated.' : ''))
            ->success()
            ->send();
    }

    public function harmonizeMarkSingle(int $sessionId, string $status): void
    {
        $student = $this->harmonizerStudent;
        if (! $student) {
            return;
        }

        $authorizedId = $this->getBaseSessionsQuery()->where('id', $sessionId)->value('id');
        if (! $authorizedId) {
            return;
        }

        app(AttendanceService::class)->harmonizeStudentAttendance(
            studentId: $student->id,
            sessionIds: [(int) $authorizedId],
            status: $status,
            updateNotes: false
        );

        Notification::make()
            ->title('Session attendance updated')
            ->body("{$student->name} marked as " . ucfirst($status) . '.')
            ->success()
            ->duration(2200)
            ->send();
    }

    public function harmonizeUpdateSingleNote(int $sessionId, string $notes): void
    {
        $student = $this->harmonizerStudent;
        if (! $student) {
            return;
        }

        $authorizedId = $this->getBaseSessionsQuery()->where('id', $sessionId)->value('id');
        if (! $authorizedId) {
            return;
        }

        app(AttendanceService::class)->harmonizeStudentAttendance(
            studentId: $student->id,
            sessionIds: [(int) $authorizedId],
            status: null,
            notes: $notes,
            updateNotes: true
        );

        Notification::make()
            ->title('Comment saved')
            ->success()
            ->duration(2000)
            ->send();
    }
}
