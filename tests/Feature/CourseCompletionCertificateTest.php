<?php

namespace Tests\Feature;

use App\Filament\Instructor\Pages\StudentResults;
use App\Filament\Student\Pages\Courses as StudentCoursesPage;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\CourseSection;
use App\Models\Enrollment;
use App\Models\User;
use App\Notifications\CertificateIssuedNotification;
use App\Services\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CourseCompletionCertificateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\CourseGamificationRuleSeeder::class);
    }

    public function test_certificate_is_only_available_after_instructor_marks_course_complete(): void
    {
        Notification::fake();

        $instructor = User::factory()->create([
            'role' => 'instructor',
            'email' => 'instructor@thinker.test',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
            'email' => 'student@thinker.test',
        ]);

        $course = Course::create([
            'title' => 'Advanced Robotics',
            'code' => 'ROB-301',
            'description' => 'Hands on robotics track',
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);
        $course->instructors()->attach($instructor);

        // Enroll student
        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $certificateService = app(CertificateService::class);

        // 1. Initially student is NOT eligible because instructor has not marked complete
        $eligibility = $certificateService->eligibility($student, $course);
        $this->assertFalse($eligibility['eligible']);
        $this->assertFalse($eligibility['is_instructor_completed']);
        $this->assertContains('Program completion must be signed off by your instructor', $eligibility['reasons']);

        // Student course page shows certificate locked
        $this->actingAs($student);
        Livewire::test(StudentCoursesPage::class)
            ->call('claimCertificate', $course->id);

        $this->assertDatabaseMissing('certificates', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        // 2. Instructor marks the course completion for this student
        $this->actingAs($instructor);
        Livewire::test(StudentResults::class)
            ->call('markCourseComplete', $student->id, $course->id);

        // Enrollment must be marked complete
        $enrollment->refresh();
        $this->assertNotNull($enrollment->completed_at);
        $this->assertEquals($instructor->id, $enrollment->completed_by_user_id);
        $this->assertTrue($enrollment->isCompleted());

        // Certificate should now be issued
        $this->assertDatabaseHas('certificates', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        Notification::assertSentTo($student, CertificateIssuedNotification::class);

        // 3. Student can download certificate
        $certificate = Certificate::where('user_id', $student->id)->where('course_id', $course->id)->first();
        $this->assertNotNull($certificate);

        $this->actingAs($student);
        $response = $this->get(route('certificates.download', $certificate));
        $response->assertOk();
        $response->assertSee('Advanced Robotics');
        $response->assertSee($student->name);
    }

    public function test_instructor_can_unmark_course_completion(): void
    {
        $instructor = User::factory()->create([
            'role' => 'instructor',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $course = Course::create([
            'title' => 'Cyber Security',
            'code' => 'CYB-201',
            'description' => 'Security fundamentals',
            'is_active' => true,
        ]);
        $course->instructors()->attach($instructor);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'completed_at' => now(),
            'completed_by_user_id' => $instructor->id,
        ]);

        $this->actingAs($instructor);
        Livewire::test(StudentResults::class)
            ->call('unmarkCourseComplete', $student->id, $course->id);

        $enrollment->refresh();
        $this->assertNull($enrollment->completed_at);
        $this->assertNull($enrollment->completed_by_user_id);
        $this->assertFalse($enrollment->isCompleted());
    }

    public function test_preexisting_certificate_is_locked_and_hidden_until_instructor_signs_off(): void
    {
        $instructor = User::factory()->create([
            'role' => 'instructor',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $course = Course::create([
            'title' => 'Cloud Computing',
            'code' => 'CLD-101',
            'description' => 'Cloud infrastructure',
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);
        $course->instructors()->attach($instructor);

        // Student is enrolled, but instructor has NOT signed off (completed_at is null)
        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'completed_at' => null,
        ]);

        // Pre-existing certificate row exists in database (e.g. from prior platform version)
        $certificate = Certificate::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'verification_code' => 'LOCKTEST123',
            'issued_at' => now()->subDays(5),
        ]);

        // 1. CertificateService::issue returns null because enrollment completed_at is null
        $this->assertNull(app(CertificateService::class)->issue($student, $course));

        // 2. Student cannot download certificate (forbidden / locked)
        $this->actingAs($student);
        $downloadResponse = $this->get(route('certificates.download', $certificate));
        $downloadResponse->assertForbidden();

        // 3. Public verification does not validate it
        $verifyResponse = $this->get(route('certificates.verify', 'LOCKTEST123'));
        $verifyResponse->assertOk();
        $verifyResponse->assertSee('Certificate Not Found');

        // 4. Student Certificates page does not display it
        $this->actingAs($student);
        Livewire::test(\App\Filament\Student\Pages\Certificates::class)
            ->assertSet('certificates', []);

        // 5. Student Courses page shows certificate locked (not claimed)
        $coursesTest = Livewire::test(StudentCoursesPage::class);
        $courseData = collect($coursesTest->get('courses'))->firstWhere('id', $course->id);
        $this->assertFalse($courseData['certificate_claimed']);
        $this->assertStringContainsString('Program completion must be signed off by your instructor', $courseData['certificate_lock_reason']);

        // 6. Instructor signs off
        $this->actingAs($instructor);
        Livewire::test(StudentResults::class)
            ->call('markCourseComplete', $student->id, $course->id);

        $enrollment->refresh();
        $this->assertTrue($enrollment->isCompleted());

        // 7. Now student can download
        $this->actingAs($student);
        $this->get(route('certificates.download', $certificate))->assertOk();

        // 8. Public verification is now authentic
        $verifySuccess = $this->get(route('certificates.verify', 'LOCKTEST123'));
        $verifySuccess->assertOk();
        $verifySuccess->assertSee('Authentic Certificate');
    }

    public function test_instructor_unmarking_completion_deletes_and_locks_certificate(): void
    {
        $instructor = User::factory()->create([
            'role' => 'instructor',
        ]);

        $student = User::factory()->create([
            'role' => 'student',
        ]);

        $course = Course::create([
            'title' => 'Data Engineering',
            'code' => 'DAT-201',
            'description' => 'Data pipelines',
            'is_active' => true,
        ]);
        $course->instructors()->attach($instructor);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'completed_at' => now(),
            'completed_by_user_id' => $instructor->id,
        ]);

        $certificate = Certificate::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'verification_code' => 'DATAENG999',
            'issued_at' => now(),
        ]);

        $this->actingAs($instructor);
        Livewire::test(StudentResults::class)
            ->call('markCourseComplete', $student->id, $course->id);

        $this->assertTrue($student->badges()->where('badges.key', 'course_completed')->exists());
        $this->assertDatabaseHas('xp_transactions', [
            'user_id' => $student->id,
            'source' => 'course_completed',
            'source_id' => $course->id,
        ]);

        Livewire::test(StudentResults::class)
            ->call('unmarkCourseComplete', $student->id, $course->id);

        $enrollment->refresh();
        $this->assertNull($enrollment->completed_at);
        $this->assertFalse($enrollment->isCompleted());

        // Certificate record must be deleted
        $this->assertDatabaseMissing('certificates', [
            'id' => $certificate->id,
        ]);

        // Course completed badge and XP must be revoked
        $this->assertFalse($student->badges()->where('badges.key', 'course_completed')->exists());
        $this->assertDatabaseMissing('xp_transactions', [
            'user_id' => $student->id,
            'source' => 'course_completed',
        ]);
    }

    public function test_certificate_renders_template_qr_signatures_pdf_and_option_a_verification(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'name' => 'Mutale Kabamba',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $instructor = User::factory()->create([
            'name' => 'Chanda Mwansa',
            'role' => 'instructor',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'name' => 'Bwalya Phiri',
            'role' => 'student',
            'is_active' => true,
        ]);

        // Admin and Instructor upload PNG signatures via profile update endpoint
        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'signature' => UploadedFile::fake()->image('admin-sig.png', 200, 80),
            ])
            ->assertRedirect();

        $this->actingAs($instructor)
            ->patch(route('profile.update'), [
                'signature' => UploadedFile::fake()->image('instr-sig.png', 200, 80),
            ])
            ->assertRedirect();

        $admin->refresh();
        $instructor->refresh();
        $this->assertNotNull($admin->signature_path);
        $this->assertNotNull($instructor->signature_path);

        $course = Course::create([
            'title' => 'Cloud Architecture',
            'code' => 'CLD-301',
            'description' => 'Cloud fundamentals',
            'key_outcome' => 'deploy resilient cloud infrastructure and CI/CD pipelines',
            'is_active' => true,
        ]);
        $course->instructors()->attach($instructor);

        CourseSection::create(['course_id' => $course->id, 'title' => 'Cloud Foundations', 'order_column' => 1]);
        CourseSection::create(['course_id' => $course->id, 'title' => 'Containers & Scaling', 'order_column' => 2]);

        Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'completed_at' => now(),
            'completed_by_user_id' => $instructor->id,
        ]);

        $certificate = app(CertificateService::class)->issue($student, $course);
        $this->assertNotNull($certificate);
        $this->assertMatchesRegularExpression('/^CLD301-\d{3}BP$/', $certificate->verification_code);

        // Preview / Print HTML view
        $this->actingAs($student);
        $preview = $this->get(route('certificates.download', $certificate));
        $preview->assertOk()
            ->assertSee('CERTIFICATE')
            ->assertSee('OF COMPLETION')
            ->assertSee('THIS IS TO CERTIFY THAT')
            ->assertSee('Bwalya Phiri')
            ->assertSee('Cloud Architecture')
            ->assertSee('CLD-301')
            ->assertSee('Cloud Foundations')
            ->assertSee('Containers &amp; Scaling', false)
            ->assertSee('Mutale Kabamba')
            ->assertSee('Chanda Mwansa')
            ->assertSee($certificate->verification_code)
            ->assertSee('Download PDF')
            ->assertSee('Print Certificate')
            ->assertSee('Rye-Regular.ttf')
            ->assertSee('cert-issued-line')
            ->assertSee('data:image/png;base64,', false);

        // Ensure student name is not duplicated inside body copy and Issued line is on its own paragraph
        $html = $preview->getContent();
        $this->assertSame(1, preg_match('/<div class="cert-body-slot">(.*?)<\/div>/s', $html, $bodyMatch));
        $this->assertStringNotContainsString('Bwalya Phiri', $bodyMatch[1]);
        $this->assertStringContainsString('under the accredited academic standards of', $bodyMatch[1]);
        $this->assertStringContainsString('Thinker HUB', $bodyMatch[1]);

        // Direct A4 landscape PDF stream (?format=pdf)
        $pdfResponse = $this->get(route('certificates.download', ['certificate' => $certificate, 'format' => 'pdf']));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Option A Public Verification Page shows Platform, Course, Student & Instructor
        $verify = $this->get(route('certificates.verify', $certificate->verification_code));
        $verify->assertOk()
            ->assertSee(config('app.name', 'think.er HUB'))
            ->assertSee('Cloud Architecture')
            ->assertSee('Bwalya Phiri')
            ->assertSee('Chanda Mwansa')
            ->assertSee($certificate->verification_code);
    }
}
