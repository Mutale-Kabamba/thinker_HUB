<?php

namespace Tests\Feature;

use App\Filament\Instructor\Resources\ReportResource\Pages\GenerateReports as InstructorGenerateReports;
use App\Models\Assessment;
use Filament\Facades\Filament;
use Livewire\Livewire;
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
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Services\ReportGenerationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_service_compiles_student_data_and_quiz_answer_sheets(): void
    {
        $student = User::factory()->create([
            'name' => 'Alice Wonder',
            'email' => 'alice@thinker.test',
            'role' => 'student',
            'track' => 'Intermediate',
        ]);

        $course = Course::create([
            'title' => 'Advanced Backend Engineering',
            'code' => 'BACKEND301',
            'is_active' => true,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'completed_at' => null,
        ]);

        // Create a scheduled session and attendance
        $session = CourseSession::create([
            'course_id' => $course->id,
            'title' => 'Session 1: Architecture',
            'session_date' => Carbon::now()->subDays(5),
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        Attendance::create([
            'user_id' => $student->id,
            'course_session_id' => $session->id,
            'status' => 'Present',
        ]);

        // Create assignment and submission
        $assignment = Assignment::create([
            'course_id' => $course->id,
            'name' => 'Design API Specs',
            'due_date' => Carbon::now()->addDays(2),
            'scope' => 'all',
        ]);

        AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'grade' => '95',
            'status' => 'Graded',
            'submitted_at' => Carbon::now()->subDay(),
        ]);

        // Create Quiz with Questions and Options
        $quiz = Quiz::create([
            'course_id' => $course->id,
            'title' => 'REST API Fundamentals',
            'passing_score' => 70,
            'is_active' => true,
        ]);

        $question1 = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'type' => 'multiple_choice',
            'question' => 'Which HTTP status represents Success with No Content?',
            'points' => 10,
            'explanation' => 'HTTP 204 indicates success with no response payload.',
            'sort_order' => 1,
        ]);

        $optCorrect = QuizOption::create([
            'quiz_question_id' => $question1->id,
            'option_text' => '204 No Content',
            'is_correct' => true,
            'sort_order' => 1,
        ]);

        $optWrong = QuizOption::create([
            'quiz_question_id' => $question1->id,
            'option_text' => '404 Not Found',
            'is_correct' => false,
            'sort_order' => 2,
        ]);

        // Create Attempt and Answer
        $attempt = QuizAttempt::create([
            'quiz_id' => $quiz->id,
            'user_id' => $student->id,
            'started_at' => Carbon::now()->subHours(2),
            'completed_at' => Carbon::now()->subHour(),
            'score' => 10,
            'total_points' => 10,
            'percentage' => 100,
            'passed' => true,
        ]);

        QuizAnswer::create([
            'quiz_attempt_id' => $attempt->id,
            'quiz_question_id' => $question1->id,
            'quiz_option_id' => $optCorrect->id,
            'is_correct' => true,
            'points_earned' => 10,
        ]);

        $service = app(ReportGenerationService::class);
        $data = $service->getStudentAcademicData($student, $course);

        $this->assertEquals('Alice Wonder', $data['student']->name);
        $this->assertCount(1, $data['courses_data']);
        
        $courseData = $data['courses_data'][0];
        $this->assertEquals(100, $courseData['attendance_rate']);
        $this->assertEquals(95, $courseData['avg_assignment_grade']);
        $this->assertCount(1, $courseData['quizzes_log']);
        
        $quizData = $courseData['quizzes_log'][0];
        $this->assertEquals(100, $quizData['percentage']);
        $this->assertTrue($quizData['passed']);
        $this->assertCount(1, $quizData['answer_sheet']);
        
        $sheetItem = $quizData['answer_sheet'][0];
        $this->assertEquals('Which HTTP status represents Success with No Content?', $sheetItem['question_text']);
        $this->assertTrue($sheetItem['is_correct']);
        $this->assertEquals('204 No Content', $sheetItem['student_selected_text']);
        $this->assertEquals('204 No Content', $sheetItem['correct_answer_text']);

        // Verify PDF builds cleanly with valid PDF binary output
        $pdf = $service->renderStudentReportPdf($student, $course);
        $output = $pdf->output();
        $this->assertStringStartsWith('%PDF-', $output);
    }

    public function test_admin_can_download_student_report_endpoint(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student', 'name' => 'Bob Builder']);
        $course = Course::create([
            'title' => 'Web Development 101',
            'code' => 'WEB101',
            'is_active' => true,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.student', [
            'student' => $student->id,
            'course_id' => $course->id,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_download_course_analytics_endpoint(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $course = Course::create([
            'title' => 'Web Design Masterclass',
            'code' => 'DESIGN201',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.course', [
            'course' => $course->id,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_instructor_can_download_student_report_endpoint(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $student = User::factory()->create(['role' => 'student', 'name' => 'Charlie Day']);
        $course = Course::create([
            'title' => 'Vue.js Framework',
            'code' => 'VUE101',
            'is_active' => true,
            'course_by' => (string) $instructor->id,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $response = $this->actingAs($instructor)->get(route('reports.student', [
            'student' => $student->id,
            'course_id' => $course->id,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_instructor_can_access_reports_side_nav_page(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor']);
        $response = $this->actingAs($instructor)->get('/teach/reports');
        $response->assertOk();
    }

    public function test_admin_can_download_intake_report_endpoint(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'student', 'name' => 'Cohort Student']);
        $course = Course::create([
            'title' => 'Python for AI',
            'code' => 'AI101',
            'is_active' => true,
        ]);
        $intake = \App\Models\CourseIntake::create([
            'course_id' => $course->id,
            'name' => 'Batch 2026-A',
            'is_active' => true,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
        ]);

        $response = $this->actingAs($admin)->get(route('reports.intake', [
            'intake' => $intake->id,
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }

    public function test_report_service_accurately_tracks_lowercase_and_mixed_attendance_statuses(): void
    {
        $student = User::factory()->create([
            'name' => 'David Present',
            'email' => 'david@thinker.test',
            'role' => 'student',
        ]);

        $course = Course::create([
            'title' => 'Flutter Mobile Architecture',
            'code' => 'FLUTTER401',
            'is_active' => true,
        ]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        // Session 1: Present (lowercase constant from Filament Attendance manager)
        $session1 = CourseSession::create([
            'course_id' => $course->id,
            'title' => 'Session 1',
            'session_date' => Carbon::now()->subDays(4),
            'start_time' => '10:00',
            'end_time' => '11:30',
        ]);
        Attendance::create([
            'user_id' => $student->id,
            'course_session_id' => $session1->id,
            'status' => Attendance::STATUS_PRESENT, // 'present'
            'notes' => 'Active participant',
        ]);

        // Session 2: Late
        $session2 = CourseSession::create([
            'course_id' => $course->id,
            'title' => 'Session 2',
            'session_date' => Carbon::now()->subDays(3),
            'start_time' => '10:00',
            'end_time' => '11:30',
        ]);
        Attendance::create([
            'user_id' => $student->id,
            'course_session_id' => $session2->id,
            'status' => Attendance::STATUS_LATE, // 'late'
            'notes' => 'Joined 10 mins late',
        ]);

        // Session 3: Apology
        $session3 = CourseSession::create([
            'course_id' => $course->id,
            'title' => 'Session 3',
            'session_date' => Carbon::now()->subDays(2),
            'start_time' => '10:00',
            'end_time' => '11:30',
        ]);
        Attendance::create([
            'user_id' => $student->id,
            'course_session_id' => $session3->id,
            'status' => Attendance::STATUS_APOLOGY, // 'apology'
            'notes' => 'Medical appointment',
        ]);

        // Session 4: Absent
        $session4 = CourseSession::create([
            'course_id' => $course->id,
            'title' => 'Session 4',
            'session_date' => Carbon::now()->subDays(1),
            'start_time' => '10:00',
            'end_time' => '11:30',
        ]);
        Attendance::create([
            'user_id' => $student->id,
            'course_session_id' => $session4->id,
            'status' => Attendance::STATUS_ABSENT, // 'absent'
        ]);

        $service = app(ReportGenerationService::class);
        $academicData = $service->getStudentAcademicData($student, $course);
        $courseData = $academicData['courses_data'][0];

        $this->assertEquals(1, $courseData['present_count'], 'Present count must be 1');
        $this->assertEquals(1, $courseData['late_count'], 'Late count must be 1');
        $this->assertEquals(1, $courseData['apology_count'], 'Apology count must be 1');
        $this->assertEquals(1, $courseData['absent_count'], 'Absent count must be 1');
        $this->assertEquals(2, $courseData['sessions_attended'], 'Sessions attended (present + late) must be 2');
        $this->assertEquals(4, $courseData['sessions_total'], 'Total sessions must be 4');
        $this->assertEquals(50, $courseData['attendance_rate'], 'Attendance rate must be 50%');

        $sessionLog = collect($courseData['session_log'])->keyBy('session_id');
        $this->assertEquals('Present', $sessionLog[$session1->id]['status']);
        $this->assertEquals('Active participant', $sessionLog[$session1->id]['remarks']);
        $this->assertEquals('Late', $sessionLog[$session2->id]['status']);
        $this->assertEquals('Apology', $sessionLog[$session3->id]['status']);
        $this->assertEquals('Absent', $sessionLog[$session4->id]['status']);

        // Test Course Analytics data
        $courseAnalytics = $service->getCourseAnalyticsData($course);
        $this->assertEquals(1, $courseAnalytics['attendance']['present']);
        $this->assertEquals(1, $courseAnalytics['attendance']['late']);
        $this->assertEquals(1, $courseAnalytics['attendance']['apology']);
        $this->assertEquals(1, $courseAnalytics['attendance']['absent']);
        $this->assertEquals(50, $courseAnalytics['attendance']['rate']);
        $this->assertEquals(2, $courseAnalytics['roster'][0]['attended_sessions']);
    }

    public function test_digital_skills_report_removes_gamification_uses_cohort_start_date_and_calculates_attendance_to_today(): void
    {
        $student = User::factory()->create([
            'name' => 'Chileshe Mulenga',
            'email' => 'chileshe@thinker.test',
            'role' => 'student',
            'track' => 'Beginner',
            'lifetime_xp' => 450,
            'spendable_coins' => 120,
            'current_streak' => 7,
            'created_at' => Carbon::parse('2026-06-01'),
        ]);

        $course = Course::create([
            'title' => 'Digital Skills Program',
            'code' => 'DSP-PIF-101',
            'is_active' => true,
        ]);

        $intake = CourseIntake::create([
            'course_id' => $course->id,
            'name' => 'Cohort Nov 2026',
            'start_date' => '2026-11-02',
            'end_date' => '2026-12-28',
            'status' => CourseIntake::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
        ]);

        // 2 held sessions (up to today): 1 present, 1 absent => 50%
        $sPast1 = CourseSession::create([
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
            'title' => 'Intro Session',
            'session_date' => Carbon::today()->subDays(3),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);
        Attendance::create([
            'user_id' => $student->id,
            'course_session_id' => $sPast1->id,
            'status' => Attendance::STATUS_PRESENT,
        ]);

        $sPast2 = CourseSession::create([
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
            'title' => 'Spreadsheets Session',
            'session_date' => Carbon::today()->subDay(),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);
        Attendance::create([
            'user_id' => $student->id,
            'course_session_id' => $sPast2->id,
            'status' => Attendance::STATUS_ABSENT,
        ]);

        // 3 future sessions should NOT dilute attendance rate up to generation day
        foreach ([3, 6, 10] as $offset) {
            CourseSession::create([
                'course_id' => $course->id,
                'course_intake_id' => $intake->id,
                'title' => "Future Session +{$offset}",
                'session_date' => Carbon::today()->addDays($offset),
                'start_time' => '09:00',
                'end_time' => '11:00',
            ]);
        }

        $service = app(ReportGenerationService::class);
        $data = $service->getStudentAcademicData($student, $course);

        $this->assertTrue($data['hide_gamification']);
        $this->assertSame('Nov 02, 2026', $data['enrollment_date']);
        $this->assertSame(1, $data['courses_data'][0]['sessions_attended']);
        $this->assertSame(2, $data['courses_data'][0]['sessions_total']);
        $this->assertSame(5, $data['courses_data'][0]['sessions_all_scheduled']);
        $this->assertEquals(50, $data['courses_data'][0]['attendance_rate']);
        $this->assertEquals(50, $data['overall_stats']['overall_attendance_rate']);

        $html = view('reports.student-report', $data)->render();
        $this->assertStringContainsString('Nov 02, 2026', $html);
        $this->assertStringContainsString('1/2 to date (5 total)', $html);
        $this->assertStringContainsString('5 total scheduled sessions', $html);
        $this->assertStringContainsString('(1/2 held to', $html);
        $this->assertStringNotContainsString('XP & Coins:', $html);
        $this->assertStringNotContainsString('Active Streak:', $html);
        $this->assertStringNotContainsString('450 XP', $html);
        $this->assertStringNotContainsString('120 Coins', $html);

        // Course analytics also excludes future sessions from denominator while showing full course scheduled total
        $courseAnalytics = $service->getCourseAnalyticsData($course, $intake->id);
        $this->assertEquals(50, $courseAnalytics['attendance']['rate']);
        $this->assertSame(2, $courseAnalytics['attendance']['total_sessions']);
        $this->assertSame(5, $courseAnalytics['attendance']['total_all_scheduled_sessions']);
        $this->assertSame('Nov 02, 2026', $courseAnalytics['roster'][0]['enrolled_at']);
        $courseHtml = view('reports.course-report', $courseAnalytics)->render();
        $this->assertStringContainsString('5 Total Scheduled', $courseHtml);
        $this->assertStringContainsString('1/2 to date (5 total)', $courseHtml);
    }

    public function test_instructor_can_drop_student_with_comments_and_add_narrative_to_report(): void
    {
        $instructor = User::factory()->create(['role' => 'instructor', 'is_active' => true]);
        $student = User::factory()->create([
            'name' => 'Mwamba Banda',
            'email' => 'mwamba@thinker.test',
            'role' => 'student',
            'is_active' => true,
        ]);

        $course = Course::create([
            'title' => 'Digital Skills Program',
            'code' => 'DSP-PIF-202',
            'is_active' => true,
        ]);
        $course->instructors()->attach($instructor->id);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        Filament::setCurrentPanel(Filament::getPanel('instructor'));

        Livewire::actingAs($instructor)
            ->test(InstructorGenerateReports::class)
            ->set('selectedCourseId', $course->id)
            ->set('selectedStudentId', $student->id)
            ->set('instructorNarrative', 'Demonstrated strong spreadsheet skills during week 1 before consecutive absences.')
            ->call('saveNarrative')
            ->call('openDropModal', $enrollment->id)
            ->set('dropDate', '2026-12-03')
            ->set('dropReason', 'Missed 4 consecutive practical sessions without prior apology notice.')
            ->call('confirmDropStudent')
            ->assertHasNoErrors();

        $enrollment->refresh();
        $this->assertTrue($enrollment->isDropped());
        $this->assertSame('2026-12-03', $enrollment->dropped_at?->toDateString());
        $this->assertSame('Missed 4 consecutive practical sessions without prior apology notice.', $enrollment->drop_reason);
        $this->assertSame('Demonstrated strong spreadsheet skills during week 1 before consecutive absences.', $enrollment->instructor_narrative);

        $service = app(ReportGenerationService::class);
        $data = $service->getStudentAcademicData($student, $course);
        $html = view('reports.student-report', $data)->render();

        $this->assertStringContainsString('STUDENT DROPPED', $html);
        $this->assertStringContainsString('Dropped on Dec 03, 2026', $html);
        $this->assertStringContainsString('Instructor Comments (Reason Dropped):', $html);
        $this->assertStringContainsString('Missed 4 consecutive practical sessions without prior apology notice.', $html);
        $this->assertStringContainsString('INSTRUCTOR NARRATIVE', $html);
        $this->assertStringContainsString('Demonstrated strong spreadsheet skills during week 1 before consecutive absences.', $html);

        $courseAnalytics = $service->getCourseAnalyticsData($course);
        $courseHtml = view('reports.course-report', $courseAnalytics)->render();
        $this->assertStringContainsString('Dropped', $courseHtml);
        $this->assertStringContainsString('Dec 03, 2026', $courseHtml);
        $this->assertStringContainsString('Missed 4 consecutive practical sessions without prior apology notice.', $courseHtml);
    }

    public function test_reports_include_svg_charts_and_gender_based_reporting(): void
    {
        $femaleStudent = User::factory()->create([
            'name' => 'Thandiwe Zulu',
            'email' => 'thandiwe@thinker.test',
            'role' => 'student',
            'gender' => 'Female',
            'is_active' => true,
        ]);

        $maleStudent = User::factory()->create([
            'name' => 'Lombe Mwape',
            'email' => 'lombe@thinker.test',
            'role' => 'student',
            'gender' => 'Male',
            'is_active' => true,
        ]);

        $course = Course::create([
            'title' => 'Applied Data Analytics',
            'code' => 'DATA200',
            'is_active' => true,
        ]);

        $intake = CourseIntake::create([
            'course_id' => $course->id,
            'name' => 'Cohort Dec 2026',
            'start_date' => '2026-12-01',
            'status' => CourseIntake::STATUS_ACTIVE,
            'is_active' => true,
        ]);

        $femaleEnrollment = Enrollment::create([
            'user_id' => $femaleStudent->id,
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
            'completed_at' => now(),
            'status' => Enrollment::ENROLLMENT_COMPLETED,
        ]);

        Enrollment::create([
            'user_id' => $maleStudent->id,
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
        ]);

        $session = CourseSession::create([
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
            'title' => 'Data Wrangling Lab',
            'session_date' => Carbon::today()->subDays(2),
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        Attendance::create([
            'user_id' => $femaleStudent->id,
            'course_session_id' => $session->id,
            'status' => Attendance::STATUS_PRESENT,
        ]);

        Attendance::create([
            'user_id' => $maleStudent->id,
            'course_session_id' => $session->id,
            'status' => Attendance::STATUS_ABSENT,
        ]);

        $assignment = Assignment::create([
            'course_id' => $course->id,
            'course_intake_id' => $intake->id,
            'name' => 'SQL Case Study',
            'due_date' => Carbon::today()->subDay(),
            'scope' => 'all',
        ]);

        AssignmentSubmission::create([
            'assignment_id' => $assignment->id,
            'user_id' => $femaleStudent->id,
            'grade' => '88',
            'status' => 'Graded',
        ]);

        $service = app(ReportGenerationService::class);

        // 1. Student Report includes visual SVG charts and renders cleanly to PDF
        $studentData = $service->getStudentAcademicData($femaleStudent, $course);
        $this->assertArrayHasKey('attendance_donut', $studentData['charts']);
        $this->assertArrayHasKey('performance_bar', $studentData['charts']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $studentData['charts']['attendance_donut']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $studentData['charts']['performance_bar']);
        $this->assertSame('Female', $studentData['student_gender']);

        $studentHtml = view('reports.student-report', $studentData)->render();
        $this->assertStringContainsString('Attendance Composition Chart', $studentHtml);
        $this->assertStringContainsString('Academic Performance Chart', $studentHtml);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $studentHtml);
        $this->assertStringStartsWith('%PDF-', $service->renderStudentReportPdf($femaleStudent, $course)->output());

        // 2. Course & Intake Analytics include gender breakdown and charts
        $analytics = $service->getCourseAnalyticsData($course, $intake->id);
        $genderRows = collect($analytics['gender_breakdown'])->keyBy('label');

        $this->assertSame(1, $genderRows['Female']['count']);
        $this->assertEquals(50.0, $genderRows['Female']['share_pct']);
        $this->assertEquals(100.0, $genderRows['Female']['attendance_rate']);
        $this->assertEquals(88.0, $genderRows['Female']['avg_assignment_grade']);
        $this->assertSame(1, $genderRows['Female']['completed_count']);

        $this->assertSame(1, $genderRows['Male']['count']);
        $this->assertEquals(50.0, $genderRows['Male']['share_pct']);
        $this->assertEquals(0.0, $genderRows['Male']['attendance_rate']);
        $this->assertSame(0, $genderRows['Male']['completed_count']);

        $courseHtml = view('reports.course-report', $analytics)->render();
        $this->assertStringContainsString('GENDER-BASED ENROLLMENT', $courseHtml);
        $this->assertStringContainsString('Gender Disaggregated', $courseHtml);
        $this->assertStringContainsString('Attendance Composition Chart', $courseHtml);
        $this->assertStringContainsString('Assignment Grade Distribution Chart', $courseHtml);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $courseHtml);

        $intakeHtml = view('reports.intake-report', $analytics)->render();
        $this->assertStringContainsString('GENDER-BASED ENROLLMENT', $intakeHtml);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $intakeHtml);

        $this->assertStringStartsWith('%PDF-', $service->renderCourseReportPdf($course, $intake->id)->output());
        $this->assertStringStartsWith('%PDF-', $service->renderIntakeReportPdf($intake)->output());
    }
}
