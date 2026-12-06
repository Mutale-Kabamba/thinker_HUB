<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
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
            ->assertSee('Teaching & Learning')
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
        foreach (['/manage', '/manage/students', '/manage/accounting-dashboard', '/manage/ai-copilot', '/manage/settings'] as $url) {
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

    public function test_mobile_ergonomics_pwa_meta_and_student_overview_mobile_order_render_correctly(): void
    {
        $student = User::factory()->create([
            'name' => 'Mobile Learner',
            'role' => 'student',
            'is_active' => true,
        ]);

        $course = Course::create([
            'title' => 'Mobile Web Foundations',
            'slug' => 'mobile-web-foundations',
            'code' => 'MW-101',
            'overview' => 'Mobile-first responsive design.',
            'fees' => '500',
            'delivery_mode' => Course::DELIVERY_SELF_PACED,
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);

        // Public & Auth metadata checks (Mi Browser color-scheme protection, #7c3aed PWA theme-color, 100dvh, desktop preloader bypass)
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="theme-color" content="#7c3aed">', false)
            ->assertSee('<meta name="apple-mobile-web-app-status-bar-style" content="default">', false)
            ->assertSee('<meta name="color-scheme" content="light">', false)
            ->assertSee('@media (min-width: 1024px)', false)
            ->assertSee('flex flex-col md:flex-row items-center gap-2 md:gap-4', false)
            ->assertSeeInOrder(['Privacy', '|', 'Cookies', '|', 'T&amp;Cs'], false)
            ->assertSee('left-2.5 right-2.5 bottom-[4.5rem]', false)
            ->assertSee('grid grid-cols-2 sm:flex sm:flex-wrap', false)
            ->assertSee('public-theme-toggle', false)
            ->assertSee('window.__togglePublicTheme', false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('<meta name="color-scheme" content="light">', false)
            ->assertSee('min-h-dvh', false);

        $this->get(route('checkout.show', ['course' => $course->id]))
            ->assertOk()
            ->assertSee('min-height: 100dvh;', false)
            ->assertSee('viewport-fit=cover', false);

        // Student Overview mobile priority ordering & GPU/curved-edge responsive CSS guards
        Enrollment::query()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);

        $this->actingAs($student);
        $this->get('/learn/overview')
            ->assertOk()
            ->assertSee('id="tour-student-hero"', false)
            ->assertSee('order-1 lg:order-none', false)
            ->assertSee('id="tour-student-continue"', false)
            ->assertSee('order-2 lg:order-none', false)
            ->assertSee('id="tour-student-status"', false)
            ->assertSee('order-3 lg:order-none', false)
            ->assertSee('id="tour-student-agenda"', false)
            ->assertSee('order-4 lg:order-none', false)
            ->assertSee('id="tour-student-courses-card"', false)
            ->assertSee('order-5 lg:order-none', false)
            ->assertSee('id="tour-student-calendar"', false)
            ->assertSee('order-6 lg:order-none', false)
            ->assertSee('id="tour-student-scores"', false)
            ->assertSee('order-7 lg:order-none', false)
            ->assertSee('id="tour-student-ranking"', false)
            ->assertSee('order-8 lg:order-none', false)
            ->assertSee('backdrop-filter: none !important;', false);
    }

    public function test_interactive_tables_filters_and_search_render_across_portals_and_public_views(): void
    {
        $admin = User::factory()->create([
            'name' => 'Table Admin',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $instructor = User::factory()->create([
            'name' => 'Table Instructor',
            'role' => 'instructor',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'name' => 'Table Student',
            'role' => 'student',
            'is_active' => true,
        ]);

        $course = Course::create([
            'title' => 'Interactive Systems Design',
            'slug' => 'interactive-systems-design',
            'code' => 'ISD-301',
            'overview' => 'Compact tables and live search.',
            'fees' => '800',
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);
        $course->instructors()->attach($instructor->id);

        // Public catalog & network interactive search + filters
        $this->get(route('landing.courses'))
            ->assertOk()
            ->assertSee('Search courses by title, code, or skill...', false)
            ->assertSee('Fee: Low to High');

        $this->get(route('landing.instructors'))
            ->assertOk()
            ->assertSee('Search members by name, skill, or company...', false);

        // Admin Filament table + quick search + global search page
        $this->actingAs($admin);
        $this->get('/manage/users')
            ->assertOk()
            ->assertSee('Quick search... (/)', false)
            ->assertSee('fi-ta-ctn', false);

        $this->get('/manage/search?q=Table')
            ->assertOk()
            ->assertSee('hub-filter-chip', false)
            ->assertSee('Table Student');

        // Student interactive toolbars across workspaces + search
        $this->actingAs($student);
        foreach (['/learn/courses', '/learn/assignments', '/learn/assessments', '/learn/quizzes', '/learn/materials', '/learn/opportunities'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('hub-search-input', false);
        }

        $this->get('/learn/search?q=Interactive')
            ->assertOk()
            ->assertSee('hub-filter-chip', false);
    }

    public function test_continue_learning_only_renders_for_self_paced_scorm_enrollments(): void
    {
        $student = User::factory()->create([
            'name' => 'Cohort Only Learner',
            'role' => 'student',
            'is_active' => true,
        ]);

        $cohortCourse = Course::create([
            'title' => 'Live Cohort Bootcamp',
            'slug' => 'live-cohort-bootcamp',
            'code' => 'LCB-101',
            'overview' => 'Live instructor-led sessions.',
            'fees' => '1000',
            'delivery_mode' => Course::DELIVERY_COHORT,
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);

        Enrollment::query()->create([
            'user_id' => $student->id,
            'course_id' => $cohortCourse->id,
        ]);

        // Cohort-only enrollment must NOT render Continue Learning widget
        $this->actingAs($student);
        $this->get('/learn/overview')
            ->assertOk()
            ->assertDontSee('id="tour-student-continue"', false)
            ->assertDontSee('Offline Library', false);

        // Enrolling in a self-paced SCORM course activates Continue Learning ONLY for that course
        $selfPacedCourse = Course::create([
            'title' => 'Self-Paced SCORM Track',
            'slug' => 'self-paced-scorm-track',
            'code' => 'SCORM-202',
            'overview' => 'On-demand interactive SCORM module.',
            'fees' => '0',
            'delivery_mode' => Course::DELIVERY_SELF_PACED,
            'is_active' => true,
            'is_open_enrollment' => true,
        ]);

        Enrollment::query()->create([
            'user_id' => $student->id,
            'course_id' => $selfPacedCourse->id,
        ]);

        $this->get('/learn/overview')
            ->assertOk()
            ->assertSee('id="tour-student-continue"', false)
            ->assertSee('Self-Paced SCORM Track')
            ->assertSee('Offline Library');

        \Livewire\Livewire::test(\App\Livewire\Student\ContinueLearningWidget::class)
            ->assertSee('Self-Paced SCORM Track')
            ->assertDontSee('Live Cohort Bootcamp');
    }

    public function test_homepage_featured_opportunities_articles_and_blogs_picks_one_of_each(): void
    {
        $blogger = User::factory()->create(['name' => 'Blogger Writer', 'role' => 'blogger']);
        $researcher = User::factory()->create(['name' => 'Research Analyst', 'role' => 'researcher']);
        $employer = User::factory()->create(['name' => 'Tech Employer', 'role' => 'employer']);

        $opportunityPost = \App\Models\HubPost::create([
            'author_id' => $employer->id,
            'title' => 'Zambia AI Graduate Fellowship 2026',
            'slug' => 'zambia-ai-graduate-fellowship-2026',
            'type' => 'opportunity',
            'category' => 'Scholarships',
            'excerpt' => 'Funded 6-month fellowship.',
            'content' => '<p>Apply today.</p>',
            'is_published' => true,
        ]);

        $tipPost = \App\Models\HubPost::create([
            'author_id' => $researcher->id,
            'title' => 'Practical Tip: Zero-Copy Queries',
            'slug' => 'practical-tip-zero-copy-queries',
            'type' => 'tip_trick',
            'category' => 'Data Engineering',
            'excerpt' => 'Faster analytics on small servers.',
            'content' => '<p>Technical article.</p>',
            'is_published' => true,
        ]);

        $blogPost = \App\Models\HubPost::create([
            'author_id' => $blogger->id,
            'title' => 'Inside Lusaka Fintech Innovation',
            'slug' => 'inside-lusaka-fintech-innovation',
            'type' => 'blog',
            'category' => 'Technology',
            'excerpt' => 'A community blog perspective.',
            'content' => '<p>Blog content.</p>',
            'is_published' => true,
        ]);

        $olderBlog = \App\Models\HubPost::create([
            'author_id' => $blogger->id,
            'title' => 'Older Secondary Blog Post',
            'slug' => 'older-secondary-blog-post',
            'type' => 'blog',
            'category' => 'General',
            'excerpt' => 'Older post should not crowd out the single pick.',
            'content' => '<p>Older.</p>',
            'is_published' => true,
        ]);
        $olderBlog->forceFill(['created_at' => now()->subDays(5)])->save();

        $this->get('/')
            ->assertOk()
            ->assertSee('Opportunities, Articles')
            ->assertSee('Featured Opportunity')
            ->assertSee('Featured Article')
            ->assertSee('Featured Blog')
            ->assertSee($opportunityPost->card_image_url)
            ->assertSee($tipPost->card_image_url)
            ->assertSee($blogPost->card_image_url)
            ->assertDontSee('Key Takeaway:')
            ->assertSee('Zambia AI Graduate Fellowship 2026')
            ->assertSee('Practical Tip: Zero-Copy Queries')
            ->assertSee('Inside Lusaka Fintech Innovation')
            ->assertDontSee('Older Secondary Blog Post');
    }
}
