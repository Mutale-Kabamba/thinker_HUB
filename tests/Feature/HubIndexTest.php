<?php

namespace Tests\Feature;

use App\Livewire\Public\HubIndex;
use App\Livewire\Public\HubShow;
use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HubIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_hub_page_can_be_rendered(): void
    {
        $response = $this->get('/hub');

        $response->assertOk();
        $response->assertSeeLivewire(HubIndex::class);
    }

    public function test_videos_are_prioritized_first_in_default_sorting(): void
    {
        $author = User::factory()->create();

        $opportunity = HubPost::create([
            'title' => 'Sample Opportunity',
            'slug' => 'sample-opportunity',
            'type' => 'opportunity',
            'category' => 'Career',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $blog = HubPost::create([
            'title' => 'Sample Blog',
            'slug' => 'sample-blog',
            'type' => 'blog',
            'category' => 'Technology',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $tip = HubPost::create([
            'title' => 'Sample Tip',
            'slug' => 'sample-tip',
            'type' => 'tip_trick',
            'category' => 'Programming',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $video = HubPost::create([
            'title' => 'Sample Video',
            'slug' => 'sample-video',
            'type' => 'video',
            'category' => 'Programming',
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        Livewire::test(HubIndex::class)
            ->assertViewHas('posts', function ($posts) use ($video, $tip, $blog, $opportunity) {
                $ids = $posts->pluck('id')->toArray();
                return $ids[0] === $video->id
                    && $ids[1] === $tip->id
                    && $ids[2] === $blog->id
                    && $ids[3] === $opportunity->id;
            });
    }

    public function test_filtering_by_type(): void
    {
        $author = User::factory()->create();

        $video = HubPost::create([
            'title' => 'Laravel Video Tutorial',
            'slug' => 'laravel-video-tutorial',
            'type' => 'video',
            'category' => 'Programming',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $blog = HubPost::create([
            'title' => 'Vue JS Guide',
            'slug' => 'vue-js-guide',
            'type' => 'blog',
            'category' => 'Programming',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        Livewire::test(HubIndex::class)
            ->call('selectType', 'video')
            ->assertSee($video->title)
            ->assertDontSee($blog->title);
    }

    public function test_filtering_by_search_and_category(): void
    {
        $author = User::factory()->create();

        $post1 = HubPost::create([
            'title' => 'Unique Keyword Title',
            'slug' => 'unique-keyword-title',
            'type' => 'blog',
            'category' => 'Design',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $post2 = HubPost::create([
            'title' => 'Another Article',
            'slug' => 'another-article',
            'type' => 'blog',
            'category' => 'Career',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        Livewire::test(HubIndex::class)
            ->set('search', 'Unique Keyword')
            ->assertSee('Unique Keyword Title')
            ->assertDontSee('Another Article')
            ->call('resetSearch')
            ->assertSee('Another Article')
            ->call('selectCategory', 'Design')
            ->assertSee('Unique Keyword Title')
            ->assertDontSee('Another Article')
            ->call('resetFilters')
            ->assertSee('Another Article');
    }

    public function test_full_detail_page_can_be_rendered(): void
    {
        $author = User::factory()->create(['name' => 'Jane Mentor']);

        $post = HubPost::create([
            'title' => 'Deep Dive into Laravel Architecture',
            'slug' => 'deep-dive-into-laravel-architecture',
            'type' => 'blog',
            'category' => 'Programming',
            'excerpt' => 'Detailed explanation of service providers and containers.',
            'content' => '<p>Service providers are the central place of all Laravel application bootstrapping.</p>',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $response = $this->get('/hub/' . $post->slug);

        $response->assertOk();
        $response->assertSee('Deep Dive into Laravel Architecture');
        $response->assertSee('Jane Mentor');
        $response->assertSee('Service providers are the central place');
    }

    public function test_opportunity_external_link_and_full_page(): void
    {
        $author = User::factory()->create();

        $opp = HubPost::create([
            'title' => 'Senior Backend Engineer',
            'slug' => 'senior-backend-engineer',
            'type' => 'opportunity',
            'category' => 'Career',
            'opportunity_link' => 'https://external-jobs.com/apply/123',
            'opportunity_deadline' => now()->addDays(10),
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $response = $this->get('/hub/' . $opp->slug);

        $response->assertOk();
        $response->assertSee('https://external-jobs.com/apply/123');
        $response->assertSee('Apply / Access Opportunity');
    }

    public function test_dynamic_submission_modal_routes_opportunity_and_tips(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(HubIndex::class)
            ->call('openSubmitModal')
            ->set('submitType', 'tip_trick')
            ->set('submitTitle', 'Clever Eloquent Query Tip')
            ->set('submitCategory', 'Programming')
            ->set('submitExcerpt', 'Use chunking to optimize memory.')
            ->set('submitCodeSnippet', 'User::chunk(100, function ($users) {});')
            ->set('submitProTip', 'Always index foreign keys!')
            ->call('submitResource');

        $this->assertDatabaseHas('hub_posts', [
            'title' => 'Clever Eloquent Query Tip',
            'type' => 'tip_trick',
            'code_snippet' => 'User::chunk(100, function ($users) {});',
            'pro_tip' => 'Always index foreign keys!',
            'is_published' => true,
        ]);

        Livewire::test(HubIndex::class)
            ->call('openSubmitModal')
            ->set('submitType', 'opportunity')
            ->set('submitTitle', 'Full Stack Developer Internship')
            ->set('submitProvider', 'TechHub Africa')
            ->set('submitOpportunityType', 'Internship')
            ->set('submitLocation', 'Remote')
            ->set('submitCompensation', '$1,200/mo')
            ->set('submitRequirements', "3+ years PHP\nVue.js experience")
            ->set('submitOpportunityLink', 'https://techhub.africa/apply')
            ->call('submitResource');

        $this->assertDatabaseHas('opportunities', [
            'title' => 'Full Stack Developer Internship',
            'provider' => 'TechHub Africa',
            'type' => 'Internship',
            'link_url' => 'https://techhub.africa/apply',
        ]);
    }

    public function test_media_attachment_submission_and_download_route(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $file = \Illuminate\Http\UploadedFile::fake()->create('cheat-sheet.pdf', 500, 'application/pdf');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        Livewire::test(HubIndex::class)
            ->call('openSubmitModal')
            ->set('submitType', 'tip_trick')
            ->set('submitTitle', 'Laravel Performance Cheat Sheet')
            ->set('submitCategory', 'Programming')
            ->set('submitFiles', [$file])
            ->call('submitResource');

        $post = HubPost::where('title', 'Laravel Performance Cheat Sheet')->first();
        $this->assertNotNull($post);
        $this->assertCount(1, $post->media);

        $media = $post->media->first();
        $this->assertEquals('cheat-sheet.pdf', $media->original_name);

        $downloadResponse = $this->get(route('media.download', $media->id));
        $downloadResponse->assertOk();
    }

    public function test_header_shows_dashboard_for_authenticated_user_and_login_for_guests(): void
    {
        $guestResponse = $this->get('/hub');
        $guestResponse->assertOk();
        $guestResponse->assertSee('Login');
        $guestResponse->assertDontSee('Dashboard (');

        $user = User::factory()->create(['name' => 'Alex Student', 'role' => 'student']);
        $authResponse = $this->actingAs($user)->get('/hub');
        $authResponse->assertOk();
        $authResponse->assertSee('Dashboard (Alex)');
    }

    public function test_contributor_registration_creates_inactive_user_pending_admin_approval(): void
    {
        Livewire::test(HubIndex::class)
            ->set('regName', 'Jane Blogger')
            ->set('regEmail', 'jane@blogger.com')
            ->set('regRole', 'blogger')
            ->set('regPassword', 'secret1234')
            ->set('regPasswordConfirmation', 'secret1234')
            ->call('registerContributor');

        $user = User::where('email', 'jane@blogger.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('blogger', $user->role);
        $this->assertFalse($user->is_active); // Inactive until approved by Admin!
    }

    public function test_contributor_roles_enforce_submission_permissions(): void
    {
        $blogger = User::factory()->create(['role' => 'blogger', 'is_active' => true]);
        $researcher = User::factory()->create(['role' => 'researcher', 'is_active' => true]);
        $employer = User::factory()->create(['role' => 'employer', 'is_active' => true]);

        $this->assertTrue($blogger->canSubmitType('blog'));
        $this->assertFalse($blogger->canSubmitType('opportunity'));

        $this->assertTrue($researcher->canSubmitType('tip_trick'));
        $this->assertFalse($researcher->canSubmitType('blog'));

        $this->assertTrue($employer->canSubmitType('opportunity'));
        $this->assertFalse($employer->canSubmitType('tip_trick'));
    }

    public function test_navigating_to_hub_with_register_query_param_opens_contributor_modal(): void
    {
        $response = $this->get(route('hub.index', ['register' => 1]));
        $response->assertOk();
        $response->assertSee('Register to Publish Resources');

        Livewire::withQueryParams(['register' => 1])
            ->test(HubIndex::class)
            ->assertSet('showRegisterModal', true);
    }

    public function test_check_and_pull_details_imports_student_profile(): void
    {
        $student = User::factory()->create([
            'name' => 'Michael Student',
            'email' => 'michael@student.com',
            'role' => 'student',
            'whatsapp' => '+260971234567',
            'bio' => 'Passionate tech learner',
            'linkedin_url' => 'https://linkedin.com/in/michael',
            'facebook_url' => 'https://facebook.com/michael',
            'portfolio_url' => 'https://michael.dev',
            'github_url' => 'https://github.com/michael',
            'instagram_url' => 'https://instagram.com/michael',
            'specialty' => 'Web & Full Stack Development',
        ]);

        Livewire::test(HubIndex::class)
            ->call('openRegisterModal')
            ->set('lookupEmail', 'michael@student.com')
            ->call('checkAndPullDetails')
            ->assertSet('regName', 'Michael Student')
            ->assertSet('regEmail', 'michael@student.com')
            ->assertSet('regWhatsapp', '+260971234567')
            ->assertSet('regBio', 'Passionate tech learner')
            ->assertSet('regLinkedinUrl', 'https://linkedin.com/in/michael')
            ->assertSet('regFacebookUrl', 'https://facebook.com/michael')
            ->assertSet('regPortfolioUrl', 'https://michael.dev')
            ->assertSet('regGithubUrl', 'https://github.com/michael')
            ->assertSet('regInstagramUrl', 'https://instagram.com/michael')
            ->assertSet('regSpecialty', 'Web & Full Stack Development')
            ->assertSet('existingUserId', $student->id)
            ->assertSet('lookupStatus', 'success')
            ->assertSee('Verified existing Student profile for Michael Student')
            ->assertSee('Your existing Thinker HUB password will be used for this profile')
            ->set('regRole', 'researcher')
            ->call('registerContributor');

        $student->refresh();
        $this->assertEquals('researcher', $student->role);
        $this->assertFalse($student->is_active);
    }

    public function test_check_and_pull_details_handles_non_existent_email(): void
    {
        Livewire::test(HubIndex::class)
            ->call('openRegisterModal')
            ->set('lookupEmail', 'unknown@random.com')
            ->call('checkAndPullDetails')
            ->assertSet('lookupStatus', 'error')
            ->assertSet('existingUserId', null)
            ->assertSee('No existing account found');
    }

    public function test_check_and_pull_details_imports_instructor_application_social_links(): void
    {
        $instructor = User::factory()->create([
            'name' => 'Dr. Jane Instructor',
            'email' => 'jane@instructor.com',
            'role' => 'instructor',
            'whatsapp' => null,
            'bio' => null,
            'linkedin_url' => null,
            'facebook_url' => null,
            'portfolio_url' => null,
        ]);

        \App\Models\InstructorApplication::create([
            'user_id' => $instructor->id,
            'name' => 'Dr. Jane Instructor',
            'email' => 'jane@instructor.com',
            'phone' => '+260955112233',
            'whatsapp' => '+260955112233',
            'bio' => 'Senior Machine Learning Researcher and Educator',
            'linkedin_url' => 'https://linkedin.com/in/drjane',
            'facebook_url' => 'https://facebook.com/drjane',
            'portfolio_url' => 'https://drjane.ai',
            'proficiency' => 'Artificial Intelligence & Machine Learning',
            'qualifications' => 'PhD in Computer Science',
            'experience' => '10+ years teaching AI',
            'cv_path' => 'cvs/jane.pdf',
            'status' => 'approved',
        ]);

        Livewire::test(HubIndex::class)
            ->call('openRegisterModal')
            ->set('lookupEmail', 'jane@instructor.com')
            ->call('checkAndPullDetails')
            ->assertSet('regName', 'Dr. Jane Instructor')
            ->assertSet('regEmail', 'jane@instructor.com')
            ->assertSet('regWhatsapp', '+260955112233')
            ->assertSet('regBio', 'Senior Machine Learning Researcher and Educator')
            ->assertSet('regLinkedinUrl', 'https://linkedin.com/in/drjane')
            ->assertSet('regFacebookUrl', 'https://facebook.com/drjane')
            ->assertSet('regPortfolioUrl', 'https://drjane.ai')
            ->assertSet('regSpecialty', 'Artificial Intelligence & Machine Learning')
            ->assertSet('existingUserId', $instructor->id)
            ->assertSee('Your existing Thinker HUB password will be used for this profile');
    }

    public function test_dynamic_technical_specialty_options_for_roles(): void
    {
        $component = Livewire::test(HubIndex::class)
            ->call('openRegisterModal')
            ->set('regRole', 'blogger');

        $bloggerOptions = $component->get('specialtyOptions');
        $this->assertContains('Web & Full Stack Development', $bloggerOptions);
        $this->assertContains('Artificial Intelligence & Machine Learning', $bloggerOptions);

        $component->set('regRole', 'researcher');
        $researcherOptions = $component->get('specialtyOptions');
        $this->assertContains('Backend Architecture & API Engineering (Laravel, Python, Node.js, Go)', $researcherOptions);

        $component->set('regRole', 'employer');
        $employerOptions = $component->get('specialtyOptions');
        $this->assertContains('Tech Internships & Graduate Trainee Programs', $employerOptions);

        // Test custom specialty input
        $component->set('regName', 'Custom Pro')
            ->set('regEmail', 'custom@pro.com')
            ->set('regRole', 'blogger')
            ->set('regSpecialty', 'Other / Custom Specialty')
            ->set('customSpecialty', 'Quantum Computing Architecture')
            ->set('regPassword', 'password1234')
            ->set('regPasswordConfirmation', 'password1234')
            ->call('registerContributor');

        $user = User::where('email', 'custom@pro.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Quantum Computing Architecture', $user->specialty);
    }

    public function test_cards_render_images_without_key_takeaway_and_differentiate_types(): void
    {
        $author = User::factory()->create(['name' => 'Mutale Author']);

        $blog = HubPost::create([
            'title' => 'Scaling Laravel Queues in Production',
            'slug' => 'scaling-laravel-queues',
            'type' => 'blog',
            'category' => 'Technology',
            'excerpt' => 'Practical queue worker sizing notes.',
            'content' => '<p>Keep workers fast and predictable with Horizon metrics.</p>',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $tip = HubPost::create([
            'title' => 'Prevent N+1 Queries With Eager Loading',
            'slug' => 'prevent-n-plus-one',
            'type' => 'tip_trick',
            'category' => 'Programming',
            'excerpt' => 'Load relations upfront.',
            'code_snippet' => 'HubPost::with([\'author\', \'media\'])->get();',
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $opportunity = HubPost::create([
            'title' => 'Junior Cloud Support Specialist',
            'slug' => 'junior-cloud-support',
            'type' => 'opportunity',
            'category' => 'Career',
            'excerpt' => 'Support African engineering teams.',
            'extra' => [
                'opportunity_type' => 'Job Opening',
                'provider' => 'ZedCloud Systems',
                'work_mode' => 'Hybrid',
                'location' => 'Lusaka, Zambia',
                'compensation' => 'ZMW 18,000/mo',
                'application_mode' => 'platform_form',
            ],
            'is_published' => true,
            'author_id' => $author->id,
        ]);

        $this->assertNotEmpty($blog->card_image_url);
        $this->assertNotEmpty($tip->card_image_url);
        $this->assertNotEmpty($opportunity->card_image_url);

        Livewire::test(HubIndex::class)
            ->assertDontSee('Key Takeaway:')
            ->assertSee($blog->card_image_url)
            ->assertSee($tip->card_image_url)
            ->assertSee($opportunity->card_image_url)
            ->assertSee('Read Article')
            ->assertSee('View Tip')
            ->assertSee('Includes Code')
            ->assertSee('View & Apply')
            ->assertSee('ZedCloud Systems')
            ->assertSee('ZMW 18,000/mo');
    }

    public function test_applicant_can_track_application_by_reference_code(): void
    {
        $employer = User::factory()->create(['role' => 'employer', 'is_active' => true]);

        $job = HubPost::create([
            'title' => 'Graduate Laravel Developer',
            'slug' => 'graduate-laravel-developer',
            'type' => 'opportunity',
            'category' => 'Career',
            'is_published' => true,
            'author_id' => $employer->id,
            'extra' => [
                'opportunity_type' => 'Graduate Program',
                'provider' => 'ZedCloud Systems',
                'location' => 'Lusaka, Zambia',
                'work_mode' => 'Hybrid',
                'application_mode' => 'platform_form',
                'form_fields' => [
                    ['label' => 'GitHub Profile', 'type' => 'url', 'required' => true],
                ],
            ],
        ]);

        $application = HubOpportunityApplication::create([
            'hub_post_id' => $job->id,
            'reference_code' => 'TH-2026-TRACK1',
            'applicant_name' => 'Mutale Kabamba',
            'applicant_email' => 'mutale@example.com',
            'applicant_phone' => '+260977112233',
            'answers' => [
                'github_profile' => 'https://github.com/mutale-dev',
            ],
            'documents' => [
                [
                    'label' => 'CV / Resume',
                    'key' => 'cv_resume',
                    'original_name' => 'Mutale_CV.pdf',
                    'size' => 102400,
                    'path' => 'hub-applications/Mutale_CV.pdf',
                ],
            ],
            'status' => 'shortlisted',
            'reviewer_notes' => 'Confidential internal interview panel note',
            'reviewed_at' => now(),
        ]);

        Livewire::test(HubIndex::class)
            ->assertSee('Track Application')
            ->call('openTrackModal')
            ->assertSet('showTrackModal', true)
            ->set('trackCode', ' th-2026-track1 ')
            ->call('lookupApplication')
            ->assertSet('trackedApplicationId', $application->id)
            ->assertSet('trackCode', 'TH-2026-TRACK1')
            ->assertSee('Graduate Laravel Developer')
            ->assertSee('ZedCloud Systems')
            ->assertSee('Mutale Kabamba')
            ->assertSee('Shortlisted')
            ->assertSee('GitHub Profile')
            ->assertSee('https://github.com/mutale-dev')
            ->assertSee('CV / Resume')
            ->assertSee('Mutale_CV.pdf')
            ->assertDontSee('Confidential internal interview panel note');

        // Direct query param support (?track=CODE)
        $this->get('/hub?track=TH-2026-TRACK1')
            ->assertOk()
            ->assertSee('TH-2026-TRACK1')
            ->assertSee('Shortlisted')
            ->assertSee('Graduate Laravel Developer');
    }

    public function test_track_application_handles_missing_and_invalid_reference_codes(): void
    {
        Livewire::test(HubIndex::class)
            ->call('openTrackModal')
            ->set('trackCode', '   ')
            ->call('lookupApplication')
            ->assertSet('trackedApplicationId', null)
            ->assertSee('Please enter your application reference code')
            ->set('trackCode', 'TH-2026-NOTFND')
            ->call('lookupApplication')
            ->assertSet('trackedApplicationId', null)
            ->assertSee('No application found for code');
    }

    public function test_tracker_renders_structured_answers_cleanly_and_swaps_to_interview_details_at_interview_stage(): void
    {
        $employer = User::factory()->create(['role' => 'employer', 'is_active' => true]);

        $job = HubPost::create([
            'title' => 'Senior Laravel Engineer',
            'slug' => 'senior-laravel-engineer-tracker-test',
            'excerpt' => 'Build core platform APIs.',
            'body' => 'Detailed role overview.',
            'type' => 'opportunity',
            'category' => 'Career',
            'is_published' => true,
            'published_at' => now(),
            'author_id' => $employer->id,
            'extra' => [
                'opportunity_type' => 'Full-Time',
                'provider' => 'ZamPay Digital Ltd',
                'location' => 'Lusaka, Zambia',
                'application_mode' => 'platform_form',
            ],
        ]);

        $application = HubOpportunityApplication::create([
            'hub_post_id' => $job->id,
            'reference_code' => 'TH-2026-NRGQZS',
            'applicant_name' => 'Mutale Kabamba',
            'applicant_email' => 'mutale@example.com',
            'answers' => [
                [
                    'key' => 'github_or_portfolio_url',
                    'label' => 'GitHub or Portfolio URL',
                    'type' => 'url',
                    'value' => 'https://github.com/Mutale-Kabamba',
                ],
                [
                    'key' => 'years_of_production_php_laravel_experience',
                    'label' => 'Years of Production PHP / Laravel Experience',
                    'type' => 'number',
                    'value' => '4',
                ],
                [
                    'key' => 'preferred_work_arrangement',
                    'label' => 'Preferred Work Arrangement',
                    'type' => 'select',
                    'value' => 'Fully On-site',
                ],
                [
                    'key' => 'i_confirm_i_am_eligible_to_work_in_zambia',
                    'label' => 'I confirm I am eligible to work in Zambia',
                    'type' => 'checkbox',
                    'value' => '1',
                ],
            ],
            'documents' => [
                [
                    'label' => 'CV / Resume',
                    'key' => 'cv_resume',
                    'original_name' => 'Mutale_CV.pdf',
                    'size' => 102400,
                    'path' => 'hub-applications/Mutale_CV.pdf',
                ],
            ],
            'status' => 'under_review',
        ]);

        // Pre-interview stages show cleanly formatted Submitted Application Details & Attached Documents
        Livewire::test(HubIndex::class)
            ->call('openTrackModal')
            ->set('trackCode', 'TH-2026-NRGQZS')
            ->call('lookupApplication')
            ->assertSee('Submitted Application Details')
            ->assertSee('GitHub or Portfolio URL')
            ->assertSee('https://github.com/Mutale-Kabamba')
            ->assertSee('Years of Production PHP / Laravel Experience')
            ->assertSee('Preferred Work Arrangement')
            ->assertSee('Fully On-site')
            ->assertSee('I confirm I am eligible to work in Zambia')
            ->assertSee('Yes')
            ->assertSee('Attached Documents')
            ->assertSee('Mutale_CV.pdf')
            ->assertDontSee('years_of_production_php_laravel_experience, Years of Production');

        $this->assertSame(['physical' => 'Physical', 'online' => 'Online'], HubOpportunityApplication::INTERVIEW_FORMATS);
        $this->assertSame([
            'standard_oral' => 'Standard Oral',
            'practical' => 'Practical',
            'presentation' => 'Presentation',
            'live_demonstration' => 'Live Demonstration',
            'standard_test_written' => 'Standard Test (Written)',
        ], HubOpportunityApplication::INTERVIEW_TYPES);

        // At Interview stage, multi-round Interview Details are shown and Submitted Details / Documents are hidden
        $application->update([
            'status' => 'interview',
            'interview_details' => [
                'rounds_count' => 2,
                'rounds' => [
                    [
                        'round_number' => 1,
                        'title' => 'Technical Screening',
                        'interview_type' => 'standard_test_written',
                        'format' => 'online',
                        'platform' => 'google_meet',
                        'meeting_link' => 'https://meet.google.com/abc-defg-hij',
                        'date' => '2026-12-10',
                        'time' => '10:00 AM, CAT',
                        'contact' => 'Jane Banda · Engineering Lead',
                        'contact_details' => '+260977123456',
                        'instructions' => 'Prepare a 10-minute walkthrough of a recent Laravel project.',
                    ],
                    [
                        'round_number' => 2,
                        'title' => 'Practical Panel',
                        'interview_type' => 'live_demonstration',
                        'format' => 'physical',
                        'location' => '42 Kabompo Road, Livingstone',
                        'map_url' => 'https://maps.google.com/?q=-17.8419,25.8542',
                        'date' => '2026-12-17',
                        'time' => '02:00 PM, CAT',
                        'contact' => 'Rabecca Banda',
                        'contact_details' => 'rabecca@zampay.zm',
                        'instructions' => 'Bring your laptop for the live demonstration.',
                    ],
                ],
            ],
        ]);

        $roundOneCalUrl = $application->fresh()->googleCalendarUrl(1);
        $roundTwoCalUrl = $application->fresh()->googleCalendarUrl(2);
        $this->assertNotNull($roundOneCalUrl);
        $this->assertNotNull($roundTwoCalUrl);
        $this->assertStringContainsString('dates=20261210T080000Z%2F20261210T090000Z', $roundOneCalUrl);
        $this->assertStringContainsString('dates=20261217T120000Z%2F20261217T130000Z', $roundTwoCalUrl);
        $this->assertStringContainsString('ctz=Africa%2FLusaka', $roundOneCalUrl);

        Livewire::test(HubIndex::class)
            ->call('openTrackModal')
            ->set('trackCode', 'TH-2026-NRGQZS')
            ->call('lookupApplication')
            ->assertSee('Interview Details & Schedule')
            ->assertSee('2 Interview Rounds')
            ->assertSee('Round 1 of 2')
            ->assertSee('Technical Screening')
            ->assertSee('Standard Test (Written)')
            ->assertSee('Google Meet')
            ->assertSee('https://meet.google.com/abc-defg-hij')
            ->assertSee('Round 2 of 2')
            ->assertSee('Practical Panel')
            ->assertSee('Live Demonstration')
            ->assertSee('Physical')
            ->assertSee('42 Kabompo Road, Livingstone')
            ->assertSee('Open in Google Maps')
            ->assertSee('https://maps.google.com/?q=-17.8419,25.8542')
            ->assertSee('Rabecca Banda')
            ->assertSee('rabecca@zampay.zm')
            ->assertSee('Sync Round 1 to Google Calendar')
            ->assertSee('Sync Round 2 to Google Calendar')
            ->assertSee($roundOneCalUrl)
            ->assertSee($roundTwoCalUrl)
            ->assertDontSee('Submitted Application Details')
            ->assertDontSee('Attached Documents')
            ->assertDontSee('Years of Production PHP / Laravel Experience')
            ->assertDontSee('Mutale_CV.pdf');
    }
}
