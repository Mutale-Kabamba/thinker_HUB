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
}
