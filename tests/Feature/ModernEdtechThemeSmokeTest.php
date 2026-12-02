<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModernEdtechThemeSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_public_pages_render_modern_edtech_purple_and_orange_theme(): void
    {
        $instructor = User::factory()->create([
            'name' => 'Brooklyn Simmons',
            'role' => 'instructor',
            'is_active' => true,
            'specialty' => 'Python & Machine Learning',
        ]);

        $course = Course::create([
            'title' => 'Supervised Machine Learning: Regression and Classification',
            'slug' => 'supervised-machine-learning',
            'code' => 'ML-101',
            'overview' => 'Hands-on machine learning models and practical workflows.',
            'fees' => '1500',
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);
        $course->instructors()->attach($instructor->id);

        // 1. Homepage (/)
        $this->get('/')
            ->assertOk()
            ->assertSee('Teaching in the Internet age')
            ->assertSee('Join as Instructor')
            ->assertSee('Join as Student')
            ->assertSee('Popular Courses')
            ->assertSee('Top Categories')
            ->assertSee('relevance drives out resistance.')
            ->assertSee('Testimonials')
            ->assertSee('Supervised Machine Learning: Regression and Classification')
            ->assertSee('Course Fee')
            ->assertSee('K1,500');

        // 2. Courses Catalog
        $this->get(route('landing.courses'))
            ->assertOk()
            ->assertSee('Popular Courses')
            ->assertSee('Supervised Machine Learning')
            ->assertSee('K1,500');

        // 3. Course Detail (/courses/{course}/{slug})
        $this->get(route('landing.courses.show', ['course' => $course->id, 'slug' => Str::slug($course->title)]))
            ->assertOk()
            ->assertSee($course->title)
            ->assertSee('Brooklyn Simmons')
            ->assertSee('Course Tuition Fee')
            ->assertSee('K1,500');

        // 4. Network / Instructors
        $this->get(route('landing.instructors'))
            ->assertOk()
            ->assertSee('Talent Network')
            ->assertSee('Brooklyn Simmons');

        $this->get(route('landing.instructors.show', ['instructor' => $instructor->id, 'slug' => Str::slug($instructor->name)]))
            ->assertOk()
            ->assertSee('Brooklyn Simmons')
            ->assertSee('K1,500');

        $this->get(route('landing.instructors.apply'))
            ->assertOk()
            ->assertSee('Join as an')
            ->assertSee('Instructor');

        // 5. Knowledge Hub (/hub) & Contact (/contact)
        $this->get(route('hub.index'))
            ->assertOk()
            ->assertSee('Opportunities');

        $this->get(route('landing.contact'))
            ->assertOk()
            ->assertSee('Send a Message');

        // 6. Auth Pages (/login & /register)
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign In')
            ->assertSee('Fingerprint / Passkey');

        $this->get('/register')
            ->assertOk()
            ->assertSee('Create Your Account');
    }

    public function test_student_portal_pages_render_modern_edtech_purple_and_orange_theme(): void
    {
        $student = User::factory()->create([
            'name' => 'Maya Banda',
            'role' => 'student',
            'is_active' => true,
        ]);

        $course = Course::create([
            'title' => 'Applied Data Analytics',
            'slug' => 'applied-data-analytics',
            'code' => 'DA-201',
            'overview' => 'Practical analytics workflows and reporting.',
            'fees' => '1500',
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);

        $this->actingAs($student);

        $this->get('/learn')->assertRedirect('/learn/overview');

        $pages = [
            '/learn/overview',
            '/learn/courses',
            '/learn/schedule',
            '/learn/materials',
            '/learn/assignments',
            '/learn/assessments',
            '/learn/quizzes',
            '/learn/certificates',
            '/learn/study-buddy',
            '/learn/community',
            '/learn/opportunities',
            '/learn/settings',
        ];

        foreach ($pages as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $response->assertSee('fi-panel-student');
            $response->assertSee('#7c3aed', false);
        }

        // Student Overview uses the editorial Fraunces heading class and purple/orange cards
        $this->get('/learn/overview')
            ->assertOk()
            ->assertSee('et-serif')
            ->assertSee('Study Buddy');

        // Student Courses shows visible course tuition amounts
        $this->get('/learn/courses')
            ->assertOk()
            ->assertSee('Applied Data Analytics')
            ->assertSee('K1,500');
    }

    public function test_free_courses_never_display_a_fallback_fee_amount(): void
    {
        $student = User::factory()->create([
            'name' => 'Free Learner',
            'role' => 'student',
            'is_active' => true,
        ]);

        $nullFeeCourse = Course::create([
            'title' => 'Open Web Literacy',
            'slug' => 'open-web-literacy',
            'code' => 'OWL-100',
            'overview' => 'Free introductory web skills.',
            'fees' => null,
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);

        $textFreeCourse = Course::create([
            'title' => 'Community Coding Circle',
            'slug' => 'community-coding-circle',
            'code' => 'CCC-101',
            'overview' => 'Free - 4 weeks community track.',
            'fees' => 'Free - 4 weeks',
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);

        $jsonFreeRepeaterCourse = Course::create([
            'title' => 'AI Literacy Starter Cohort',
            'slug' => 'ai-literacy-starter-cohort',
            'code' => 'AIL-102',
            'overview' => 'Free starter cohort with duration in amount field.',
            'fees' => json_encode([
                ['category' => 'group', 'level' => 'Beginner', 'amount' => 'Free (6 Weeks)', 'duration' => '6 Weeks'],
            ]),
            'is_active' => true,
            'is_open_enrollment' => false,
        ]);

        $this->assertTrue($nullFeeCourse->isFreeCourse());
        $this->assertFalse($nullFeeCourse->isPayable());
        $this->assertSame(0.0, $nullFeeCourse->getNumericFeeForOption('Beginner'));

        $this->assertTrue($textFreeCourse->isFreeCourse());
        $this->assertFalse($textFreeCourse->isPayable());
        $this->assertSame(0.0, $textFreeCourse->getNumericFeeForOption('Beginner'));

        $this->assertTrue($jsonFreeRepeaterCourse->isFreeCourse());
        $this->assertFalse($jsonFreeRepeaterCourse->isPayable());
        $this->assertSame(0.0, $jsonFreeRepeaterCourse->getNumericFee());

        // Public catalog & course detail must show Free and NOT invent K1,500, K4, or K6
        $this->get(route('landing.courses'))
            ->assertOk()
            ->assertSee('Open Web Literacy')
            ->assertSee('AI Literacy Starter Cohort')
            ->assertSee('Free')
            ->assertDontSee('K1,500')
            ->assertDontSee('K4')
            ->assertDontSee('K6')
            ->assertDontSee('Selected Cohort');

        $this->get(route('landing.courses.show', ['course' => $nullFeeCourse->id, 'slug' => 'open-web-literacy']))
            ->assertOk()
            ->assertSee('Free Enrollment')
            ->assertSee('Enroll Free')
            ->assertDontSee('K1,500');

        // Student Portal Courses page must show Free and Enroll Free, never K1,500
        $this->actingAs($student);
        $this->get('/learn/courses')
            ->assertOk()
            ->assertSee('Open Web Literacy')
            ->assertSee('Free')
            ->assertSee('Enroll Free')
            ->assertDontSee('K1,500')
            ->assertDontSee('K4');
    }

    public function test_all_other_portals_render_modern_edtech_purple_and_orange_theme(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $instructor = User::factory()->create([
            'name' => 'Instructor User',
            'role' => 'instructor',
            'is_active' => true,
        ]);

        $contributor = User::factory()->create([
            'name' => 'Contributor User',
            'role' => 'blogger',
            'is_active' => true,
        ]);

        $parent = User::factory()->create([
            'name' => 'Parent User',
            'role' => 'parent',
            'is_active' => true,
        ]);

        // 1. Admin Portal (/manage)
        $this->actingAs($admin);
        foreach (['/manage', '/manage/accounting-dashboard', '/manage/ai-copilot', '/manage/settings'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('fi-panel-admin')
                ->assertSee('#7c3aed', false)
                ->assertSee('fraunces', false)
                ->assertSee('15.25rem', false);
        }

        // 2. Instructor Workspace (/teach)
        $this->actingAs($instructor);
        $this->get('/teach')->assertRedirect('/teach/instructor-overview');
        foreach (['/teach/instructor-overview', '/teach/schedule', '/teach/analytics', '/teach/student-results', '/teach/broadcasts', '/teach/settings'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('fi-panel-instructor')
                ->assertSee('#7c3aed', false)
                ->assertSee('fraunces', false);
        }

        // 3. Contributor Desk (/contribute)
        $this->actingAs($contributor);
        $this->get('/contribute')->assertRedirect('/contribute/contributor-overview');
        foreach (['/contribute/contributor-overview', '/contribute/settings'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('fi-panel-contributor')
                ->assertSee('#7c3aed', false)
                ->assertSee('fraunces', false);
        }

        // 4. Parents Portal (/parent)
        $this->actingAs($parent);
        $this->get('/parent')->assertRedirect('/parent/overview');
        foreach (['/parent/overview', '/parent/manage-kids', '/parent/parents-chat', '/parent/parent-settings'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('fi-panel-parent')
                ->assertSee('#7c3aed', false)
                ->assertSee('fraunces', false);
        }
    }
}
