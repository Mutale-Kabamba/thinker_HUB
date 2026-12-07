<?php

namespace Tests\Feature;

use App\Filament\Instructor\Resources\CourseResource\Pages\EditCourse as InstructorEditCourse;
use App\Filament\Instructor\Resources\CourseResource\Pages\ListCourses as InstructorListCourses;
use App\Filament\Instructor\Resources\StudentResource\Pages\EditStudent as InstructorEditStudent;
use App\Filament\Instructor\Resources\StudentResource\Pages\ListStudents as InstructorListStudents;
use App\Filament\Instructor\Resources\StudentResource\StudentResource\RelationManagers\EnrollmentsRelationManager as InstructorEnrollmentsRelationManager;
use App\Filament\Resources\Courses\Pages\ListCourses as AdminListCourses;
use App\Filament\Resources\Courses\RelationManagers\StudentsRelationManager;
use App\Filament\Resources\Users\Pages\ListUsers as AdminListUsers;
use App\Models\Course;
use App\Models\CourseIntake;
use App\Models\Enrollment;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ManualStudentEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_enroll_student_from_courses_table_and_users_table(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $studentA = User::factory()->create(['name' => 'Student One', 'role' => 'student', 'is_active' => true]);
        $studentB = User::factory()->create(['name' => 'Student Two', 'role' => 'student', 'is_active' => true]);
        $course = Course::create(['title' => 'Cloud Fundamentals', 'code' => 'CLD-101', 'is_active' => true]);

        // Enroll from Admin Courses table
        Livewire::actingAs($admin)
            ->test(AdminListCourses::class)
            ->callTableAction('enrollStudent', $course, [
                'student_ids' => [$studentA->id],
                'payment_status' => Enrollment::STATUS_PAID,
                'fee_amount' => 350,
                'payment_notes' => 'Paid at desk',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $studentA->id,
            'course_id' => $course->id,
            'payment_status' => Enrollment::STATUS_PAID,
            'registration_type' => Enrollment::CHANNEL_ADMIN_MANUAL,
            'registered_by_user_id' => $admin->id,
        ]);

        // Enroll from Admin Users table
        Livewire::actingAs($admin)
            ->test(AdminListUsers::class)
            ->callTableAction('enrollInCourse', $studentB, [
                'course_id' => $course->id,
                'payment_status' => Enrollment::STATUS_FREE,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $studentB->id,
            'course_id' => $course->id,
            'payment_status' => Enrollment::STATUS_FREE,
            'registration_type' => Enrollment::CHANNEL_ADMIN_MANUAL,
        ]);
    }

    public function test_instructor_can_enroll_student_in_assigned_course(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('instructor'));

        $instructor = User::factory()->create(['role' => 'instructor', 'is_active' => true]);
        $student = User::factory()->create(['name' => 'Learner Jane', 'role' => 'student', 'is_active' => true]);
        $course = Course::create([
            'title' => 'React Essentials',
            'code' => 'RCT-101',
            'instructor_id' => $instructor->id,
            'is_active' => true,
        ]);
        $instructor->instructorCourses()->attach($course->id);

        Livewire::actingAs($instructor)
            ->test(InstructorListCourses::class)
            ->callTableAction('enrollStudent', $course, [
                'student_ids' => [$student->id],
                'payment_status' => Enrollment::STATUS_FREE,
                'payment_notes' => 'Added by instructor',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'registration_type' => Enrollment::CHANNEL_INSTRUCTOR_MANUAL,
            'registered_by_user_id' => $instructor->id,
        ]);
    }

    public function test_instructor_can_edit_enrollment_details_from_students_and_relation_managers(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('instructor'));

        $instructor = User::factory()->create(['role' => 'instructor', 'is_active' => true]);
        $otherInstructor = User::factory()->create(['role' => 'instructor', 'is_active' => true]);
        $student = User::factory()->create(['name' => 'Editable Learner', 'role' => 'student', 'is_active' => true]);

        $course = Course::create([
            'title' => 'Digital Skills Track',
            'code' => 'DST-201',
            'instructor_id' => $instructor->id,
            'course_by' => (string) $instructor->id,
            'fees' => 500,
            'is_active' => true,
        ]);
        $instructor->instructorCourses()->attach($course->id);

        $otherCourse = Course::create([
            'title' => 'Restricted External Course',
            'code' => 'EXT-999',
            'instructor_id' => $otherInstructor->id,
            'course_by' => (string) $otherInstructor->id,
            'fees' => 900,
            'is_active' => true,
        ]);

        $intakeA = CourseIntake::create([
            'course_id' => $course->id,
            'name' => 'Cohort Jan',
            'status' => CourseIntake::STATUS_ACTIVE,
            'start_date' => '2026-01-10',
        ]);

        $intakeB = CourseIntake::create([
            'course_id' => $course->id,
            'name' => 'Cohort May',
            'status' => CourseIntake::STATUS_ACTIVE,
            'start_date' => '2026-05-05',
        ]);

        $enrollment = Enrollment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'course_intake_id' => $intakeA->id,
            'status' => Enrollment::ENROLLMENT_ACTIVE,
            'payment_status' => Enrollment::STATUS_FREE,
            'is_free' => true,
            'fee_amount' => 0,
            'registration_type' => Enrollment::CHANNEL_INSTRUCTOR_MANUAL,
            'registered_by_user_id' => $instructor->id,
        ]);

        // 1a. Attempting unauthorized course switch in Instructor Student List fails validation cleanly
        Livewire::actingAs($instructor)
            ->test(InstructorListStudents::class)
            ->callTableAction('edit_enrollment_details', $student, [
                'enrollment_id' => $enrollment->id,
                'course_id' => $otherCourse->id,
                'course_intake_id' => $intakeB->id,
                'enrollment_status' => Enrollment::ENROLLMENT_DROPPED,
                'dropped_date' => '2026-06-15',
                'drop_reason' => 'Relocated to another province',
            ])
            ->assertHasTableActionErrors(['course_id']);

        $this->assertSame($course->id, (int) $enrollment->fresh()->course_id);

        // 1b. Edit via Instructor Student List for authorized course updates cohort, standing, payment, and narrative
        Livewire::actingAs($instructor)
            ->test(InstructorListStudents::class)
            ->callTableAction('edit_enrollment_details', $student, [
                'enrollment_id' => $enrollment->id,
                'course_id' => $course->id,
                'course_intake_id' => $intakeB->id,
                'enrollment_status' => Enrollment::ENROLLMENT_DROPPED,
                'dropped_date' => '2026-06-15',
                'drop_reason' => 'Relocated to another province',
                'instructor_narrative' => 'Strong early participation prior to relocation.',
                'registration_type' => Enrollment::CHANNEL_ADMIN_MANUAL,
                'fee_type' => 'paid',
                'fee_amount' => 450,
                'payment_method' => 'mobile_money',
                'provider' => 'Airtel Money',
                'transaction_reference' => 'TXN-EDIT-901',
                'payment_notes' => 'Part payment verified by finance',
            ])
            ->assertHasNoTableActionErrors();

        $enrollment->refresh();
        $this->assertSame($course->id, (int) $enrollment->course_id);
        $this->assertSame($intakeB->id, (int) $enrollment->course_intake_id);
        $this->assertSame(Enrollment::ENROLLMENT_DROPPED, $enrollment->status);
        $this->assertSame('2026-06-15', $enrollment->dropped_at?->format('Y-m-d'));
        $this->assertSame('Relocated to another province', $enrollment->drop_reason);
        $this->assertSame('Strong early participation prior to relocation.', $enrollment->instructor_narrative);
        $this->assertSame(Enrollment::STATUS_PAID, $enrollment->payment_status);
        $this->assertFalse((bool) $enrollment->is_free);
        $this->assertSame('TXN-EDIT-901', $enrollment->transaction_reference);

        $this->assertDatabaseHas('payments', [
            'enrollment_id' => $enrollment->id,
            'course_id' => $course->id,
            'amount' => 450,
            'payment_method' => 'mobile_money',
            'provider' => 'Airtel Money',
            'reference' => 'TXN-EDIT-901',
        ]);

        // 2. Edit directly from Student EnrollmentsRelationManager to Completed
        Livewire::actingAs($instructor)
            ->test(InstructorEnrollmentsRelationManager::class, [
                'ownerRecord' => $student,
                'pageClass' => InstructorEditStudent::class,
            ])
            ->callTableAction('edit_enrollment_details', $enrollment, [
                'course_id' => $course->id,
                'course_intake_id' => $intakeA->id,
                'enrollment_status' => Enrollment::ENROLLMENT_COMPLETED,
                'completed_date' => '2026-07-20',
                'instructor_narrative' => 'Returned and completed capstone assessment.',
                'registration_type' => Enrollment::CHANNEL_INSTRUCTOR_MANUAL,
                'fee_type' => 'free',
                'payment_notes' => 'Converted to scholarship waiver',
            ])
            ->assertHasNoTableActionErrors();

        $enrollment->refresh();
        $this->assertSame(Enrollment::ENROLLMENT_COMPLETED, $enrollment->status);
        $this->assertNull($enrollment->dropped_at);
        $this->assertNull($enrollment->drop_reason);
        $this->assertSame('2026-07-20', $enrollment->completed_at?->format('Y-m-d'));
        $this->assertSame($intakeA->id, (int) $enrollment->course_intake_id);
        $this->assertTrue((bool) $enrollment->is_free);
        $this->assertSame('Returned and completed capstone assessment.', $enrollment->instructor_narrative);

        // 3. Edit from Course StudentsRelationManager (instructor panel) transitioning completed -> dropped clears completed_at
        Livewire::actingAs($instructor)
            ->test(StudentsRelationManager::class, [
                'ownerRecord' => $course,
                'pageClass' => InstructorEditCourse::class,
            ])
            ->callTableAction('edit_enrollment_details', $enrollment, [
                'course_id' => $course->id,
                'course_intake_id' => $intakeB->id,
                'enrollment_status' => Enrollment::ENROLLMENT_DROPPED,
                'dropped_date' => '2026-08-01',
                'drop_reason' => 'Withdrew after mid-term review',
                'instructor_narrative' => 'Updated via course roster relation manager.',
                'registration_type' => Enrollment::CHANNEL_INSTRUCTOR_MANUAL,
                'fee_type' => 'free',
            ])
            ->assertHasNoTableActionErrors();

        $enrollment->refresh();
        $this->assertSame(Enrollment::ENROLLMENT_DROPPED, $enrollment->status);
        $this->assertNull($enrollment->completed_at);
        $this->assertSame('2026-08-01', $enrollment->dropped_at?->format('Y-m-d'));
        $this->assertSame('Withdrew after mid-term review', $enrollment->drop_reason);
        $this->assertSame('Updated via course roster relation manager.', $enrollment->instructor_narrative);
    }
}
