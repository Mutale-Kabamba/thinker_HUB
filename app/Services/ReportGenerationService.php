<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentSubmission;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseIntake;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDF;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ReportGenerationService
{
    /**
     * Generate and retrieve full data array for Student Performance Dossier / Academic Transcript.
     */
    public function getStudentAcademicData(User $student, ?Course $scopedCourse = null, array $options = []): array
    {
        $includeAnswerSheets = $options['include_answer_sheets'] ?? true;
        $includeAttendanceLog = $options['include_attendance_log'] ?? true;
        $asOfDate = Carbon::today();

        $enrollmentsQuery = Enrollment::query()
            ->with(['course.instructors', 'course.intakes', 'intake', 'droppedBy'])
            ->where('user_id', $student->id);

        if ($scopedCourse) {
            $enrollmentsQuery->where('course_id', $scopedCourse->id);
        }

        $enrollments = $enrollmentsQuery->get();

        $coursesData = [];
        $overallStats = [
            'enrolled_courses_count' => $enrollments->count(),
            'completed_courses_count' => 0,
            'total_sessions_attended' => 0,
            'total_sessions_scheduled' => 0,
            'total_assignments_submitted' => 0,
            'total_assignments_graded' => 0,
            'average_assignment_grade' => 0,
            'total_assessments_passed' => 0,
            'total_quizzes_passed' => 0,
            'total_quiz_points_earned' => 0,
            'total_quiz_points_possible' => 0,
        ];

        $assignmentGradesSum = 0;
        $assignmentGradesCount = 0;

        foreach ($enrollments as $enrollment) {
            $course = $enrollment->course;
            if (! $course) {
                continue;
            }

            if ($enrollment->isCompleted()) {
                $overallStats['completed_courses_count']++;
            }

            // 1. Attendance & Sessions (scoped to enrollment intake when sessions exist for it; attendance rate calculated up to report generation day)
            $allCourseSessions = CourseSession::query()
                ->where('course_id', $course->id)
                ->orderBy('session_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();

            $sessions = ($enrollment->course_intake_id && $allCourseSessions->where('course_intake_id', $enrollment->course_intake_id)->isNotEmpty())
                ? $allCourseSessions->where('course_intake_id', $enrollment->course_intake_id)->values()
                : $allCourseSessions;

            $attendances = Attendance::query()
                ->where('user_id', $student->id)
                ->whereIn('course_session_id', $sessions->pluck('id'))
                ->get()
                ->keyBy('course_session_id');

            $sessionLog = [];
            $presentCount = 0;
            $lateCount = 0;
            $apologyCount = 0;
            $absentCount = 0;
            $sessionsUpToDateCount = 0;
            $attendedUpToDate = 0;

            foreach ($sessions as $session) {
                $att = $attendances->get($session->id);
                $sessionDate = $session->session_date ? Carbon::parse($session->session_date) : null;
                $isCancelled = strtolower((string) $session->status) === 'cancelled';
                $isUpToReportDate = ! $isCancelled && $sessionDate !== null && $sessionDate->copy()->startOfDay()->lte($asOfDate);
                $rawStatus = $att?->status !== null ? strtolower(trim((string) $att->status)) : null;

                if ($isCancelled) {
                    $status = 'Cancelled';
                } elseif ($rawStatus === Attendance::STATUS_PRESENT || $rawStatus === 'present') {
                    $status = 'Present';
                    $presentCount++;
                    if ($isUpToReportDate) {
                        $attendedUpToDate++;
                    }
                } elseif ($rawStatus === Attendance::STATUS_LATE || $rawStatus === 'late') {
                    $status = 'Late';
                    $lateCount++;
                    if ($isUpToReportDate) {
                        $attendedUpToDate++;
                    }
                } elseif ($rawStatus === Attendance::STATUS_APOLOGY || $rawStatus === 'apology' || $rawStatus === 'excused') {
                    $status = 'Apology';
                    $apologyCount++;
                } elseif ($rawStatus === Attendance::STATUS_ABSENT || $rawStatus === 'absent') {
                    $status = 'Absent';
                    if ($isUpToReportDate) {
                        $absentCount++;
                    }
                } else {
                    $status = ($isUpToReportDate && $sessionDate->isPast()) ? 'Absent' : 'Upcoming';
                    if ($status === 'Absent') {
                        $absentCount++;
                    }
                }

                if ($isUpToReportDate) {
                    $sessionsUpToDateCount++;
                }

                $sessionLog[] = [
                    'session_id' => $session->id,
                    'title' => $session->title ?: "Session #{$session->id}",
                    'session_date' => $sessionDate ? $sessionDate->format('M d, Y') : 'TBD',
                    'time' => $session->start_time ? Carbon::parse($session->start_time)->format('H:i') : null,
                    'status' => $status,
                    'remarks' => $att?->notes ?? $att?->remarks,
                    'is_past' => $isUpToReportDate,
                ];
            }

            $totalHeldToDate = $sessionsUpToDateCount;
            $attendanceRate = $totalHeldToDate > 0 ? round(($attendedUpToDate / $totalHeldToDate) * 100) : 100;

            $overallStats['total_sessions_attended'] += $attendedUpToDate;
            $overallStats['total_sessions_scheduled'] += $totalHeldToDate;

            // 2. Assignments & Submissions
            $assignments = Assignment::query()
                ->where('course_id', $course->id)
                ->orderBy('due_date', 'asc')
                ->get();

            $assignmentSubmissions = AssignmentSubmission::query()
                ->where('user_id', $student->id)
                ->whereIn('assignment_id', $assignments->pluck('id'))
                ->get()
                ->keyBy('assignment_id');

            $assignmentsLog = [];
            $courseAssignmentGradesSum = 0;
            $courseAssignmentGradesCount = 0;

            foreach ($assignments as $assignment) {
                $sub = $assignmentSubmissions->get($assignment->id);
                $grade = $sub?->grade !== null ? (float) $sub->grade : null;
                $isSubmitted = $sub !== null && in_array($sub->status, ['Submitted', 'Graded', 'Checked', 'Returned']);
                
                $dueDate = $assignment->due_date ? Carbon::parse($assignment->due_date) : null;
                $onTimeStatus = 'Not Submitted';
                if ($isSubmitted) {
                    $overallStats['total_assignments_submitted']++;
                    $submittedAt = $sub->submitted_at ?? $sub->created_at;
                    if ($dueDate && $submittedAt) {
                        $subDate = Carbon::parse($submittedAt);
                        $onTimeStatus = $subDate->lte($dueDate->copy()->endOfDay()) ? 'On Time' : 'Late';
                    } else {
                        $onTimeStatus = 'Submitted';
                    }
                } elseif ($dueDate && $dueDate->isPast()) {
                    $onTimeStatus = 'Overdue';
                } else {
                    $onTimeStatus = 'Pending';
                }

                if ($grade !== null) {
                    $overallStats['total_assignments_graded']++;
                    $courseAssignmentGradesSum += $grade;
                    $courseAssignmentGradesCount++;
                    $assignmentGradesSum += $grade;
                    $assignmentGradesCount++;
                }

                $assignmentsLog[] = [
                    'assignment_id' => $assignment->id,
                    'name' => $assignment->name,
                    'due_date' => $dueDate ? $dueDate->format('M d, Y') : 'No Due Date',
                    'status' => $sub?->status ?? ($dueDate && $dueDate->isPast() ? 'Missing' : 'Pending'),
                    'on_time_status' => $onTimeStatus,
                    'submitted_at' => $sub?->submitted_at ? Carbon::parse($sub->submitted_at)->format('M d, Y H:i') : ($sub?->created_at ? Carbon::parse($sub->created_at)->format('M d, Y H:i') : '-'),
                    'grade' => $grade,
                    'feedback' => $sub?->feedback,
                    'has_files' => ! empty($sub?->all_file_paths),
                    'file_count' => count($sub?->all_file_paths ?? []),
                    'text_content' => $sub?->content,
                    'link' => $sub?->link,
                ];
            }

            $courseAvgAssignmentGrade = $courseAssignmentGradesCount > 0 ? round($courseAssignmentGradesSum / $courseAssignmentGradesCount, 1) : null;

            // 3. Assessments & Submissions
            $assessments = Assessment::query()
                ->where('course_id', $course->id)
                ->orderBy('due_date', 'asc')
                ->get();

            $assessmentSubmissions = AssessmentSubmission::query()
                ->where('user_id', $student->id)
                ->whereIn('assessment_id', $assessments->pluck('id'))
                ->get()
                ->keyBy('assessment_id');

            $assessmentsLog = [];
            foreach ($assessments as $assessment) {
                $sub = $assessmentSubmissions->get($assessment->id);
                $score = $sub?->score !== null ? (float) $sub->score : null;
                $passed = $score !== null && $score >= ($assessment->passing_score ?? 50);

                if ($passed) {
                    $overallStats['total_assessments_passed']++;
                }

                $assessmentsLog[] = [
                    'assessment_id' => $assessment->id,
                    'name' => $assessment->name ?: "Assessment #{$assessment->id}",
                    'due_date' => $assessment->due_date ? Carbon::parse($assessment->due_date)->format('M d, Y') : 'No Due Date',
                    'status' => $sub?->status ?? 'Not submitted',
                    'score' => $score,
                    'passed' => $passed,
                    'passing_score' => $assessment->passing_score ?? 50,
                    'is_retake' => (bool) ($sub?->is_retake ?? false),
                    'feedback' => $sub?->feedback,
                ];
            }

            // 4. Quizzes with FULL ACTUAL ANSWER SHEETS
            $quizzes = Quiz::query()
                ->where('course_id', $course->id)
                ->with(['questions.options'])
                ->get();

            $quizzesLog = [];
            foreach ($quizzes as $quiz) {
                $attempts = QuizAttempt::query()
                    ->where('user_id', $student->id)
                    ->where('quiz_id', $quiz->id)
                    ->orderBy('percentage', 'desc')
                    ->orderBy('completed_at', 'desc')
                    ->get();

                $bestAttempt = $attempts->first();
                $attemptCount = $attempts->count();
                $passed = (bool) ($bestAttempt?->passed ?? false);

                if ($passed) {
                    $overallStats['total_quizzes_passed']++;
                }

                if ($bestAttempt) {
                    $overallStats['total_quiz_points_earned'] += (int) ($bestAttempt->score ?? 0);
                    $overallStats['total_quiz_points_possible'] += (int) ($bestAttempt->total_points ?? 0);
                }

                // Build Answer Sheet for Best Attempt
                $answerSheet = [];
                if ($bestAttempt && $includeAnswerSheets) {
                    $answers = QuizAnswer::query()
                        ->where('quiz_attempt_id', $bestAttempt->id)
                        ->get()
                        ->keyBy('quiz_question_id');

                    foreach ($quiz->questions->sortBy('sort_order') as $index => $question) {
                        $answer = $answers->get($question->id);
                        $selectedOption = $question->options->firstWhere('id', $answer?->quiz_option_id);
                        $correctOption = $question->options->firstWhere('is_correct', true);

                        $isCorrect = (bool) ($answer?->is_correct ?? false);
                        if (! $answer && $selectedOption && $correctOption) {
                            $isCorrect = $selectedOption->id === $correctOption->id;
                        }

                        $optionsList = [];
                        foreach ($question->options as $opt) {
                            $optionsList[] = [
                                'id' => $opt->id,
                                'text' => $opt->option_text,
                                'is_correct' => (bool) $opt->is_correct,
                                'is_student_choice' => $selectedOption && $selectedOption->id === $opt->id,
                            ];
                        }

                        $answerSheet[] = [
                            'question_number' => $index + 1,
                            'question_text' => $question->question,
                            'type' => $question->type ?: 'multiple_choice',
                            'points_available' => $question->points ?? 1,
                            'points_earned' => $answer?->points_earned ?? ($isCorrect ? ($question->points ?? 1) : 0),
                            'is_correct' => $isCorrect,
                            'student_selected_text' => $selectedOption?->option_text ?: ($answer?->text_answer ?: 'No answer given'),
                            'correct_answer_text' => $correctOption?->option_text ?: 'N/A',
                            'options' => $optionsList,
                            'explanation' => $question->explanation,
                            'feedback' => $answer?->feedback,
                        ];
                    }
                }

                $quizzesLog[] = [
                    'quiz_id' => $quiz->id,
                    'title' => $quiz->title,
                    'passing_score' => $quiz->passing_score ?? 70,
                    'attempt_count' => $attemptCount,
                    'best_score' => $bestAttempt?->score,
                    'total_points' => $bestAttempt?->total_points,
                    'percentage' => $bestAttempt?->percentage,
                    'passed' => $passed,
                    'completed_at' => $bestAttempt?->completed_at ? Carbon::parse($bestAttempt->completed_at)->format('M d, Y H:i') : null,
                    'answer_sheet' => $answerSheet,
                ];
            }

            // Summary progress percentages for this course
            $totalCourseItems = $assignments->count() + $assessments->count() + $quizzes->count();
            $completedCourseItems = $assignmentsLog ? collect($assignmentsLog)->where('status', '!=', 'Pending')->where('status', '!=', 'Missing')->count() : 0;
            $completedCourseItems += collect($assessmentsLog)->where('score', '!==', null)->count();
            $completedCourseItems += collect($quizzesLog)->where('passed', true)->count();
            $academicProgressRate = $totalCourseItems > 0 ? round(($completedCourseItems / $totalCourseItems) * 100) : 0;

            $courseIntakeStart = $enrollment->intake?->start_date
                ?? $course->intakes->firstWhere('is_active', true)?->start_date
                ?? $course->intakes->sortByDesc('start_date')->first()?->start_date;
            $courseEnrollmentDate = $courseIntakeStart ?? $enrollment->created_at ?? $student->created_at;

            $nonCancelledSessionsCount = $sessions
                ->reject(fn ($s) => strtolower((string) $s->status) === 'cancelled')
                ->count();

            $coursesData[] = [
                'course' => $course,
                'enrollment' => $enrollment,
                'instructors' => $course->instructors,
                'cohort_name' => $enrollment->intake?->name,
                'enrollment_date' => $courseEnrollmentDate ? Carbon::parse($courseEnrollmentDate)->format('M d, Y') : '-',
                'is_completed' => $enrollment->isCompleted(),
                'completed_at' => $enrollment->completed_at ? Carbon::parse($enrollment->completed_at)->format('M d, Y') : null,
                'is_dropped' => $enrollment->isDropped(),
                'dropped_at' => $enrollment->dropped_at ? Carbon::parse($enrollment->dropped_at)->format('M d, Y') : null,
                'drop_reason' => $enrollment->drop_reason,
                'dropped_by_name' => $enrollment->droppedBy?->name,
                'instructor_narrative' => $enrollment->instructor_narrative,
                'attendance_rate' => $attendanceRate,
                'sessions_attended' => $attendedUpToDate,
                'sessions_total' => $totalHeldToDate,
                'sessions_all_scheduled' => $nonCancelledSessionsCount,
                'present_count' => $presentCount,
                'late_count' => $lateCount,
                'apology_count' => $apologyCount,
                'absent_count' => $absentCount,
                'session_log' => $sessionLog,
                'assignments_log' => $assignmentsLog,
                'avg_assignment_grade' => $courseAvgAssignmentGrade,
                'assessments_log' => $assessmentsLog,
                'quizzes_log' => $quizzesLog,
                'academic_progress_rate' => $academicProgressRate,
            ];
        }

        if ($assignmentGradesCount > 0) {
            $overallStats['average_assignment_grade'] = round($assignmentGradesSum / $assignmentGradesCount, 1);
        }

        $overallStats['overall_attendance_rate'] = $overallStats['total_sessions_scheduled'] > 0
            ? round(($overallStats['total_sessions_attended'] / $overallStats['total_sessions_scheduled']) * 100)
            : 100;

        $isPlayItForward = $scopedCourse ? $scopedCourse->isPlayItForward() : false;
        if (! $isPlayItForward && $enrollments->count() > 0) {
            $pifCourse = $enrollments->map(fn ($e) => $e->course)->filter()->first(fn ($c) => $c && $c->isPlayItForward());
            if ($pifCourse && $enrollments->count() === 1) {
                $isPlayItForward = true;
            }
        }
        $hideGamification = $isPlayItForward;
        $pifLogo = $isPlayItForward ? $this->getPlayItForwardLogoDataUri() : null;

        $primaryEnrollment = $scopedCourse
            ? ($enrollments->firstWhere('course_id', $scopedCourse->id) ?? $enrollments->first())
            : $enrollments->first();
        $primaryIntakeStart = $primaryEnrollment?->intake?->start_date
            ?? $primaryEnrollment?->course?->intakes?->firstWhere('is_active', true)?->start_date
            ?? $primaryEnrollment?->course?->intakes?->sortByDesc('start_date')->first()?->start_date;
        $primaryEnrollmentDate = $primaryIntakeStart ?? $primaryEnrollment?->created_at ?? $student->created_at;

        $droppedCourses = collect($coursesData)->filter(fn (array $c): bool => ! empty($c['is_dropped']))->values()->all();
        $narrativeInput = filled($options['instructor_narrative'] ?? null)
            ? trim((string) $options['instructor_narrative'])
            : (filled($primaryEnrollment?->instructor_narrative)
                ? trim((string) $primaryEnrollment->instructor_narrative)
                : ($enrollments->pluck('instructor_narrative')->filter()->map(fn ($v) => trim((string) $v))->first() ?: null));

        $chartService = app(ReportChartService::class);
        $totalPresentAll = collect($coursesData)->sum('present_count');
        $totalLateAll = collect($coursesData)->sum('late_count');
        $totalApologyAll = collect($coursesData)->sum('apology_count');
        $totalAbsentAll = collect($coursesData)->sum('absent_count');

        $totalQuizzesAvailable = collect($coursesData)->sum(fn (array $c): int => count($c['quizzes_log'] ?? []));
        $quizPassPct = $totalQuizzesAvailable > 0
            ? round(($overallStats['total_quizzes_passed'] / $totalQuizzesAvailable) * 100)
            : 0;
        $avgCourseProgressPct = count($coursesData) > 0
            ? round(collect($coursesData)->avg('academic_progress_rate'))
            : 0;

        $studentCharts = [
            'attendance_donut' => $chartService->donutChart(
                slices: [
                    ['label' => 'Present', 'value' => $totalPresentAll, 'color' => '#16a34a'],
                    ['label' => 'Late', 'value' => $totalLateAll, 'color' => '#d97706'],
                    ['label' => 'Excused', 'value' => $totalApologyAll, 'color' => '#0284c7'],
                    ['label' => 'Absent', 'value' => $totalAbsentAll, 'color' => '#dc2626'],
                ],
                centerTop: $overallStats['overall_attendance_rate'] . '%',
                centerSub: 'Attendance',
                width: 245,
                height: 124
            ),
            'performance_bar' => $chartService->horizontalBarChart(
                bars: [
                    ['label' => 'Attendance Rate', 'value' => $overallStats['overall_attendance_rate'], 'max' => 100, 'color' => '#3b0764', 'display' => $overallStats['overall_attendance_rate'] . '%'],
                    ['label' => 'Assignment Avg', 'value' => $overallStats['average_assignment_grade'] ?: 0, 'max' => 100, 'color' => '#0284c7', 'display' => $overallStats['average_assignment_grade'] ? $overallStats['average_assignment_grade'] . '%' : 'N/A'],
                    ['label' => 'Quiz Pass Rate', 'value' => $quizPassPct, 'max' => 100, 'color' => '#16a34a', 'display' => $totalQuizzesAvailable > 0 ? $quizPassPct . '%' : 'N/A'],
                    ['label' => 'Course Progress', 'value' => $avgCourseProgressPct, 'max' => 100, 'color' => '#f59e0b', 'display' => $avgCourseProgressPct . '%'],
                ],
                width: 275,
                defaultMax: 100.0
            ),
        ];

        return [
            'student' => $student,
            'student_gender' => $this->normalizeGender($student->gender),
            'generated_at' => Carbon::now()->format('F d, Y • H:i T'),
            'as_of_date' => $asOfDate->format('M d, Y'),
            'scoped_course' => $scopedCourse,
            'options' => $options,
            'overall_stats' => $overallStats,
            'courses_data' => $coursesData,
            'enrollment_date' => $primaryEnrollmentDate ? Carbon::parse($primaryEnrollmentDate)->format('M d, Y') : '-',
            'cohort_name' => $primaryEnrollment?->intake?->name,
            'dropped_courses' => $droppedCourses,
            'instructor_narrative' => $narrativeInput,
            'hide_gamification' => $hideGamification,
            'isPlayItForward' => $isPlayItForward,
            'pifLogo' => $pifLogo,
            'charts' => $studentCharts,
        ];
    }

    /**
     * Generate and retrieve full data array for Course & Cohort Executive Analytics Report.
     */
    public function getCourseAnalyticsData(Course $course, ?int $intakeId = null, array $options = []): array
    {
        $asOfDate = Carbon::today();

        $enrollmentsQuery = Enrollment::query()
            ->with(['user', 'intake', 'droppedBy'])
            ->where('course_id', $course->id);

        if ($intakeId) {
            $enrollmentsQuery->where('course_intake_id', $intakeId);
        }

        $enrollments = $enrollmentsQuery->get();
        $studentIds = $enrollments->pluck('user_id')->unique()->filter();
        $students = User::query()
            ->whereIn('id', $studentIds)
            ->withoutTestStudents()
            ->get()
            ->keyBy('id');
        $studentIds = $students->keys();

        $intake = $intakeId ? CourseIntake::find($intakeId) : null;

        // 1. Sessions & Aggregate Attendance (calculated up to report generation date)
        $sessions = CourseSession::query()
            ->where('course_id', $course->id)
            ->when($intakeId, fn ($q) => $q->where('course_intake_id', $intakeId))
            ->orderBy('session_date', 'asc')
            ->get();

        $eligibleSessions = $sessions->filter(function ($s) use ($asOfDate): bool {
            if (strtolower((string) $s->status) === 'cancelled') {
                return false;
            }

            return $s->session_date && Carbon::parse($s->session_date)->startOfDay()->lte($asOfDate);
        });
        $eligibleSessionIds = $eligibleSessions->pluck('id');

        $allAttendances = Attendance::query()
            ->whereIn('course_session_id', $eligibleSessionIds)
            ->get();

        $presentTotal = $allAttendances->filter(fn ($a) => in_array(strtolower(trim((string) $a->status)), ['present', Attendance::STATUS_PRESENT]))->count();
        $lateTotal = $allAttendances->filter(fn ($a) => in_array(strtolower(trim((string) $a->status)), ['late', Attendance::STATUS_LATE]))->count();
        $apologyTotal = $allAttendances->filter(fn ($a) => in_array(strtolower(trim((string) $a->status)), ['apology', 'excused', Attendance::STATUS_APOLOGY]))->count();
        $absentTotal = $allAttendances->filter(fn ($a) => in_array(strtolower(trim((string) $a->status)), ['absent', Attendance::STATUS_ABSENT]))->count();
        $totalMarked = $allAttendances->filter(fn ($a) => in_array(strtolower(trim((string) $a->status)), ['present', 'late', 'apology', 'excused', 'absent']))->count();

        $aggregateAttendanceRate = $totalMarked > 0
            ? round((($presentTotal + $lateTotal) / $totalMarked) * 100, 1)
            : 100;

        // 2. Assignments & Grade Distribution
        $assignments = Assignment::query()
            ->where('course_id', $course->id)
            ->when($intakeId, fn ($q) => $q->where('course_intake_id', $intakeId))
            ->get();

        $submissions = AssignmentSubmission::query()
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->whereIn('user_id', $studentIds)
            ->get();

        $gradeCounts = [
            'A (80-100%)' => 0,
            'B (65-79%)' => 0,
            'C (50-64%)' => 0,
            'F (Below 50%)' => 0,
        ];

        $gradedSubmissions = $submissions->whereNotNull('grade');
        foreach ($gradedSubmissions as $sub) {
            $g = (float) $sub->grade;
            if ($g >= 80) {
                $gradeCounts['A (80-100%)']++;
            } elseif ($g >= 65) {
                $gradeCounts['B (65-79%)']++;
            } elseif ($g >= 50) {
                $gradeCounts['C (50-64%)']++;
            } else {
                $gradeCounts['F (Below 50%)']++;
            }
        }

        $avgAssignmentScore = $gradedSubmissions->count() > 0
            ? round($gradedSubmissions->avg('grade'), 1)
            : null;

        // 3. Assessments Metrics
        $assessments = Assessment::query()
            ->where('course_id', $course->id)
            ->when($intakeId, fn ($q) => $q->where('course_intake_id', $intakeId))
            ->get();

        $assessmentSubs = AssessmentSubmission::query()
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->whereIn('user_id', $studentIds)
            ->get();

        $gradedAssessments = $assessmentSubs->whereNotNull('score');
        $avgAssessmentScore = $gradedAssessments->count() > 0 ? round($gradedAssessments->avg('score'), 1) : null;
        $passedAssessmentCount = $gradedAssessments->filter(fn ($s) => $s->score >= 50)->count();
        $assessmentPassRate = $gradedAssessments->count() > 0 ? round(($passedAssessmentCount / $gradedAssessments->count()) * 100, 1) : null;

        // 4. Quizzes Aggregate Stats
        $quizzes = Quiz::query()
            ->where('course_id', $course->id)
            ->with(['questions.answers'])
            ->get();

        $quizAttempts = QuizAttempt::query()
            ->whereIn('quiz_id', $quizzes->pluck('id'))
            ->whereIn('user_id', $studentIds)
            ->get();

        $avgQuizPercentage = $quizAttempts->count() > 0 ? round($quizAttempts->avg('percentage'), 1) : null;
        $quizPassRate = $quizAttempts->count() > 0 ? round(($quizAttempts->where('passed', true)->count() / $quizAttempts->count()) * 100, 1) : null;

        // 5. Per-Student Roster Matrix
        $fullCourseScheduledCount = $sessions
            ->reject(fn ($s) => strtolower((string) $s->status) === 'cancelled')
            ->count();
        $studentRoster = [];
        foreach ($enrollments as $enrollment) {
            $student = $students->get($enrollment->user_id);
            if (! $student) {
                continue;
            }

            $stAttendances = $allAttendances->where('user_id', $student->id);
            $stAttended = $stAttendances->filter(fn ($a) => in_array(strtolower(trim((string) $a->status)), ['present', 'late', Attendance::STATUS_PRESENT, Attendance::STATUS_LATE]))->count();
            $stTotalSessions = $eligibleSessions->count();
            $stAttRate = $stTotalSessions > 0 ? round(($stAttended / $stTotalSessions) * 100) : 100;

            $stSubs = $submissions->where('user_id', $student->id);
            $stAvgGrade = $stSubs->whereNotNull('grade')->count() > 0 ? round($stSubs->whereNotNull('grade')->avg('grade'), 1) : null;

            $stQuizzesPassed = $quizAttempts->where('user_id', $student->id)->where('passed', true)->pluck('quiz_id')->unique()->count();
            $enrolledDateCarbon = $enrollment->intake?->start_date ?? $intake?->start_date ?? $enrollment->created_at;

            $studentRoster[] = [
                'student' => $student,
                'student_id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'gender' => $this->normalizeGender($student->gender),
                'track' => $student->track ?? 'Beginner',
                'enrolled_at' => $enrolledDateCarbon ? Carbon::parse($enrolledDateCarbon)->format('M d, Y') : '-',
                'completed' => $enrollment->isCompleted(),
                'is_completed' => $enrollment->isCompleted(),
                'completed_at' => $enrollment->completed_at ? Carbon::parse($enrollment->completed_at)->format('M d, Y') : null,
                'is_dropped' => $enrollment->isDropped(),
                'dropped_at' => $enrollment->dropped_at ? Carbon::parse($enrollment->dropped_at)->format('M d, Y') : null,
                'drop_reason' => $enrollment->drop_reason,
                'attendance_rate' => $stAttRate,
                'attended_sessions' => $stAttended,
                'sessions_attended' => $stAttended,
                'total_sessions' => $stTotalSessions,
                'sessions_total' => $stTotalSessions,
                'sessions_all_scheduled' => $fullCourseScheduledCount,
                'assignments_submitted' => $stSubs->count(),
                'avg_assignment_grade' => $stAvgGrade,
                'quizzes_passed' => $stQuizzesPassed,
                'total_quizzes' => $quizzes->count(),
            ];
        }

        $completedStudentsCount = $enrollments->whereNotNull('completed_at')->count();
        $droppedStudentsCount = collect($studentRoster)->where('is_dropped', true)->count();
        $completionRate = $enrollments->count() > 0 ? round(($completedStudentsCount / $enrollments->count()) * 100, 1) : 0;

        $genderBreakdown = $this->buildGenderBreakdown($studentRoster);

        $chartService = app(ReportChartService::class);
        $maxGradeBracket = max(1, (int) max(array_values($gradeCounts)));

        $genderSlices = array_map(fn (array $g): array => [
            'label' => $g['label'],
            'value' => $g['count'],
            'color' => $g['color'],
        ], $genderBreakdown);

        $genderPerformanceBars = [];
        foreach ($genderBreakdown as $g) {
            if ($g['count'] > 0) {
                $genderPerformanceBars[] = [
                    'label' => $g['label'] . ' Att.',
                    'value' => $g['attendance_rate'],
                    'max' => 100,
                    'color' => $g['color'],
                    'display' => $g['attendance_rate'] . '%',
                ];
            }
        }
        if ($genderPerformanceBars === []) {
            $genderPerformanceBars[] = ['label' => 'No Data', 'value' => 0, 'max' => 100, 'color' => '#94a3b8', 'display' => '0%'];
        }

        $courseCharts = [
            'attendance_donut' => $chartService->donutChart(
                slices: [
                    ['label' => 'Present', 'value' => $presentTotal, 'color' => '#16a34a'],
                    ['label' => 'Late', 'value' => $lateTotal, 'color' => '#d97706'],
                    ['label' => 'Excused', 'value' => $apologyTotal, 'color' => '#0284c7'],
                    ['label' => 'Absent', 'value' => $absentTotal, 'color' => '#dc2626'],
                ],
                centerTop: $aggregateAttendanceRate . '%',
                centerSub: 'Attendance',
                width: 245,
                height: 124
            ),
            'grade_distribution_bar' => $chartService->horizontalBarChart(
                bars: [
                    ['label' => 'A (80-100%)', 'value' => $gradeCounts['A (80-100%)'], 'max' => $maxGradeBracket, 'color' => '#16a34a', 'display' => (string) $gradeCounts['A (80-100%)']],
                    ['label' => 'B (65-79%)', 'value' => $gradeCounts['B (65-79%)'], 'max' => $maxGradeBracket, 'color' => '#0284c7', 'display' => (string) $gradeCounts['B (65-79%)']],
                    ['label' => 'C (50-64%)', 'value' => $gradeCounts['C (50-64%)'], 'max' => $maxGradeBracket, 'color' => '#d97706', 'display' => (string) $gradeCounts['C (50-64%)']],
                    ['label' => 'F (Below 50%)', 'value' => $gradeCounts['F (Below 50%)'], 'max' => $maxGradeBracket, 'color' => '#dc2626', 'display' => (string) $gradeCounts['F (Below 50%)']],
                ],
                width: 265,
                defaultMax: (float) $maxGradeBracket
            ),
            'gender_donut' => $chartService->donutChart(
                slices: $genderSlices,
                centerTop: (string) count($studentRoster),
                centerSub: 'Learners',
                width: 245,
                height: 124
            ),
            'gender_attendance_bar' => $chartService->horizontalBarChart(
                bars: $genderPerformanceBars,
                width: 265,
                defaultMax: 100.0
            ),
        ];

        $isPlayItForward = $course->isPlayItForward();
        $pifLogo = $isPlayItForward ? $this->getPlayItForwardLogoDataUri() : null;

        return [
            'course' => $course,
            'intake' => $intake,
            'isPlayItForward' => $isPlayItForward,
            'pifLogo' => $pifLogo,
            'generated_at' => Carbon::now()->format('F d, Y • H:i T'),
            'as_of_date' => $asOfDate->format('M d, Y'),
            'total_students' => $enrollments->count(),
            'completed_students_count' => $completedStudentsCount,
            'dropped_students_count' => $droppedStudentsCount,
            'completion_rate' => $completionRate,
            'attendance' => [
                'rate' => $aggregateAttendanceRate,
                'present' => $presentTotal,
                'late' => $lateTotal,
                'apology' => $apologyTotal,
                'absent' => $absentTotal,
                'total_marked' => $totalMarked,
                'total_sessions' => $eligibleSessions->count(),
                'total_all_scheduled_sessions' => $fullCourseScheduledCount,
            ],
            'assignments' => [
                'total' => $assignments->count(),
                'total_submissions' => $submissions->count(),
                'average_score' => $avgAssignmentScore,
                'grade_distribution' => $gradeCounts,
            ],
            'assessments' => [
                'total' => $assessments->count(),
                'average_score' => $avgAssessmentScore,
                'pass_rate' => $assessmentPassRate,
            ],
            'quizzes' => [
                'total' => $quizzes->count(),
                'average_score' => $avgQuizPercentage,
                'pass_rate' => $quizPassRate,
                'total_attempts' => $quizAttempts->count(),
            ],
            'gender_breakdown' => $genderBreakdown,
            'charts' => $courseCharts,
            'roster' => $studentRoster,
        ];
    }

    protected function normalizeGender(?string $raw): string
    {
        $clean = strtolower(trim((string) $raw));

        return match ($clean) {
            'female', 'f' => 'Female',
            'male', 'm' => 'Male',
            'other', 'non-binary', 'nonbinary' => 'Other',
            default => 'Unspecified',
        };
    }

    /**
     * Build gender-disaggregated enrollment, completion, attendance, and grade statistics.
     *
     * @param  array<int, array<string, mixed>>  $roster
     * @return array<int, array<string, mixed>>
     */
    protected function buildGenderBreakdown(array $roster): array
    {
        $total = count($roster);
        $palette = [
            'Female' => '#9333ea',
            'Male' => '#0284c7',
            'Other' => '#f59e0b',
            'Unspecified' => '#94a3b8',
        ];

        $buckets = [];
        foreach (['Female', 'Male', 'Other', 'Unspecified'] as $label) {
            $group = array_values(array_filter($roster, fn (array $r): bool => ($r['gender'] ?? 'Unspecified') === $label));
            $count = count($group);

            if ($count === 0 && in_array($label, ['Other', 'Unspecified'], true)) {
                continue;
            }

            $completed = count(array_filter($group, fn (array $r): bool => ! empty($r['is_completed']) && empty($r['is_dropped'])));
            $dropped = count(array_filter($group, fn (array $r): bool => ! empty($r['is_dropped'])));
            $active = max(0, $count - $completed - $dropped);

            $attSum = array_sum(array_map(fn (array $r): float => (float) ($r['attendance_rate'] ?? 0), $group));
            $attRate = $count > 0 ? round($attSum / $count, 1) : 0;

            $graded = array_values(array_filter($group, fn (array $r): bool => isset($r['avg_assignment_grade']) && $r['avg_assignment_grade'] !== null));
            $avgGrade = count($graded) > 0
                ? round(array_sum(array_map(fn (array $r): float => (float) $r['avg_assignment_grade'], $graded)) / count($graded), 1)
                : null;

            $buckets[] = [
                'label' => $label,
                'count' => $count,
                'share_pct' => $total > 0 ? round(($count / $total) * 100, 1) : 0,
                'active_count' => $active,
                'completed_count' => $completed,
                'dropped_count' => $dropped,
                'completion_rate' => $count > 0 ? round(($completed / $count) * 100, 1) : 0,
                'attendance_rate' => $attRate,
                'avg_assignment_grade' => $avgGrade,
                'color' => $palette[$label] ?? '#64748b',
            ];
        }

        return $buckets;
    }

    /**
     * Get base64 Data URI for Play it Forward logo (public/images/logos/logo2.png).
     */
    public function getPlayItForwardLogoDataUri(): ?string
    {
        $logoPath = public_path('images/logos/logo2.png');
        if (file_exists($logoPath)) {
            return 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        }
        return null;
    }

    /**
     * Render Student Dossier & Transcript PDF.
     */
    public function renderStudentReportPdf(User $student, ?Course $scopedCourse = null, array $options = []): DomPDF
    {
        $data = $this->getStudentAcademicData($student, $scopedCourse, $options);

        return Pdf::loadView('reports.student-report', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);
    }

    /**
     * Render Course & Cohort Executive Analytics PDF.
     */
    public function renderCourseReportPdf(Course $course, ?int $intakeId = null, array $options = []): DomPDF
    {
        $data = $this->getCourseAnalyticsData($course, $intakeId, $options);

        return Pdf::loadView('reports.course-report', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);
    }

    /**
     * Render Intake / Cohort Report PDF.
     */
    public function renderIntakeReportPdf(CourseIntake $intake, array $options = []): DomPDF
    {
        $course = $intake->course ?: Course::find($intake->course_id) ?: new Course(['title' => 'Cohort Course', 'code' => 'COURSE']);
        $data = $this->getCourseAnalyticsData($course, $intake->id, $options);
        $data['intake'] = $intake;

        return Pdf::loadView('reports.intake-report', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);
    }
}
