<?php

namespace Tests\Feature;

use App\Livewire\CoursePlayer;
use App\Livewire\Student\ContinueLearningWidget;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HybridCourseModeSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_cohort_courses_do_not_overlap_with_scorm_classroom_views(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);

        $cohortCourse = Course::create([
            'title' => 'Digital Skills Cohort',
            'code' => 'DSP-COHORT',
            'slug' => 'digital-skills-cohort',
            'delivery_mode' => Course::DELIVERY_COHORT,
            'is_active' => true,
        ]);

        $selfPacedCourse = Course::create([
            'title' => 'Cloud & AI Interactive Lab',
            'code' => 'CAI-101',
            'slug' => 'cloud-ai-interactive-lab',
            'delivery_mode' => Course::DELIVERY_SELF_PACED,
            'is_active' => true,
        ]);

        Lesson::create([
            'course_id' => $selfPacedCourse->id,
            'title' => 'Module 1: Intro',
            'type' => 'reading',
            'reading_body' => '<p>Welcome</p>',
            'order_column' => 1,
            'sort_order' => 1,
            'is_published' => true,
        ]);

        Enrollment::create(['user_id' => $student->id, 'course_id' => $cohortCourse->id]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $selfPacedCourse->id]);

        // 1. SCORM course picker scope excludes cohort-only courses
        $eligibleIds = Course::query()->classroomCapable()->pluck('id')->all();
        $this->assertNotContains($cohortCourse->id, $eligibleIds);
        $this->assertContains($selfPacedCourse->id, $eligibleIds);

        // 2. ContinueLearningWidget routes cohort course to Course Hub and self-paced to Classroom
        $this->actingAs($student);
        Livewire::test(ContinueLearningWidget::class)
            ->assertSee('Digital Skills Cohort')
            ->assertSee('Live Cohort')
            ->assertSee('Open Course Hub')
            ->assertSee('Cloud & AI Interactive Lab')
            ->assertSee('Self-Paced')
            ->assertSee('Resume')
            ->assertSee('/classroom/cloud-ai-interactive-lab')
            ->assertDontSee('/classroom/digital-skills-cohort');

        // 3. Direct classroom visit on a cohort-only course shows helpful Student Portal links
        Livewire::test(CoursePlayer::class, ['course' => $cohortCourse])
            ->assertSee('Live Cohort Course')
            ->assertSee('Course Materials')
            ->assertSee('Live Schedule');

        // 4. Submitting a rating in CoursePlayer updates Course average_rating & review_count for public pages
        Livewire::test(CoursePlayer::class, ['course' => $selfPacedCourse])
            ->call('submitRating', 5, 'Super clear SCORM module!');

        $selfPacedCourse->refresh();
        $this->assertEquals(5.00, (float) $selfPacedCourse->average_rating);
        $this->assertSame(1, (int) $selfPacedCourse->review_count);

        // 5. Deleting a SCORM package removes its course lesson and auto-cleans orphaned SCORM lessons
        $pkg = \App\Models\ScormPackage::create([
            'course_id' => $selfPacedCourse->id,
            'title' => 'Temp SCORM Module',
            'standard' => \App\Models\ScormPackage::STANDARD_SCORM_12,
            'storage_disk' => 'local',
            'storage_path' => 'scorm-test-temp',
            'entry_point' => 'index.html',
            'is_active' => true,
        ]);
        $scormLesson = Lesson::create([
            'course_id' => $selfPacedCourse->id,
            'title' => 'Temp SCORM Module',
            'type' => 'scorm',
            'scorm_package_id' => $pkg->id,
            'order_column' => 2,
            'sort_order' => 2,
            'is_published' => true,
        ]);
        $pkg->update(['lesson_id' => $scormLesson->id]);

        $pkg->delete();
        $this->assertDatabaseMissing('lessons', ['id' => $scormLesson->id]);

        // Legacy orphaned SCORM lesson (scorm_package_id = null) is purged automatically when CoursePlayer opens
        $orphanLesson = Lesson::create([
            'course_id' => $selfPacedCourse->id,
            'title' => 'Orphaned Old SCORM',
            'type' => 'scorm',
            'scorm_package_id' => null,
            'order_column' => 3,
            'sort_order' => 3,
            'is_published' => true,
        ]);
        Livewire::test(CoursePlayer::class, ['course' => $selfPacedCourse])
            ->assertDontSee('Orphaned Old SCORM');
        $this->assertDatabaseMissing('lessons', ['id' => $orphanLesson->id]);
    }

    public function test_multi_sco_scorm_package_populates_course_content_sections_auto_advances_and_deletes_cleanly(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $course = Course::create([
            'title' => 'MSO-101 Mastery',
            'code' => 'MSO-101',
            'slug' => 'mso-101-mastery',
            'delivery_mode' => Course::DELIVERY_SELF_PACED,
            'is_active' => true,
        ]);
        Enrollment::create(['user_id' => $student->id, 'course_id' => $course->id]);

        $zipPath = public_path('samples/imports/MSO-101_Cohort_One_SCORM_1.2.zip');
        $this->assertFileExists($zipPath);

        $package = app(\App\Services\ScormPackageService::class)->importZip($zipPath, [
            'course_id' => $course->id,
        ]);

        // 7 module sections & 17 progressive lessons populated natively in Course Content
        $this->assertSame(7, \App\Models\CourseSection::where('course_id', $course->id)->count());
        $lessons = Lesson::where('course_id', $course->id)->orderBy('order_column')->get();
        $this->assertCount(17, $lessons);
        $this->assertSame('Overview, Syllabus & 15-Session Calendar', $lessons[0]->title);
        $this->assertSame('Lessons & Hands-On Labs (1A–1C)', $lessons[1]->title);

        // CoursePlayer starts on Lesson 1 and auto-advances to Lesson 2 on scormCompleted
        $this->actingAs($student);
        Livewire::test(CoursePlayer::class, ['course' => $course])
            ->assertSet('activeLesson.id', $lessons[0]->id)
            ->assertSee('Module 1: Word Essentials')
            ->dispatch('scormCompleted', lessonId: $lessons[0]->id)
            ->assertSet('activeLesson.id', $lessons[1]->id)
            // Selecting Lesson 1 again for review keeps it completed and advances dynamically on scormNextLesson
            ->call('selectLesson', $lessons[0]->id)
            ->assertSet('activeLesson.id', $lessons[0]->id)
            ->dispatch('scormNextLesson', lessonId: $lessons[0]->id)
            ->assertSet('activeLesson.id', $lessons[1]->id);

        $this->assertDatabaseHas('lesson_progress', [
            'user_id' => $student->id,
            'lesson_id' => $lessons[0]->id,
            'is_completed' => true,
        ]);

        // Deleting the package cleans up all 17 lessons and all 7 auto-created sections
        $package->delete();
        $this->assertSame(0, Lesson::where('course_id', $course->id)->count());
        $this->assertSame(0, \App\Models\CourseSection::where('course_id', $course->id)->count());
    }
}
