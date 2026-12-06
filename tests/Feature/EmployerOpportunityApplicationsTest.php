<?php

namespace Tests\Feature;

use App\Filament\Contributor\Resources\ReceivedApplicationResource\Pages\ListReceivedApplications;
use App\Livewire\Public\HubShow;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use App\Mail\HubApplicationSubmittedMail;
use App\Mail\NewHubApplicationAlertMail;
use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class EmployerOpportunityApplicationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_sees_opportunity_intake_builder_instead_of_blogger_fields(): void
    {
        $employer = User::factory()->create([
            'role' => 'employer',
            'company' => 'ZamTech Systems',
            'is_active' => true,
        ]);

        $this->actingAs($employer)
            ->get(route('filament.contributor.resources.hub-posts.create'))
            ->assertOk()
            ->assertSee('Received Applications')
            ->assertSee('Opportunity Details')
            ->assertSee('Application Intake')
            ->assertSee('Custom Questions')
            ->assertSee('Requested Document Uploads')
            ->assertDontSee('Featured Quote')
            ->assertDontSee('Code Snippet Language');

        $blogger = User::factory()->create(['role' => 'blogger', 'is_active' => true]);
        $this->actingAs($blogger)
            ->get(route('filament.contributor.resources.received-applications.index'))
            ->assertForbidden();
    }

    public function test_email_and_external_link_opportunity_modes_render_cleanly(): void
    {
        $employer = User::factory()->create([
            'role' => 'employer',
            'company' => 'Copperbelt Ventures',
            'email' => 'jobs@copperbelt.test',
        ]);

        $emailOpp = HubPost::create([
            'author_id' => $employer->id,
            'title' => 'Junior Data Analyst',
            'slug' => 'junior-data-analyst',
            'type' => 'opportunity',
            'category' => 'Career',
            'excerpt' => 'Analyze operations data across Zambia.',
            'content' => '<p>Role responsibilities and benefits.</p>',
            'extra' => [
                'opportunity_type' => 'Job',
                'provider' => 'Copperbelt Ventures',
                'work_mode' => 'Hybrid',
                'location' => 'Kitwe, Zambia',
                'compensation' => 'K14,000/mo',
                'application_mode' => 'email',
                'application_email' => 'talent@copperbelt.test',
                'application_email_subject' => 'Data Analyst Application',
                'application_instructions' => 'Attach all documents in a single email before Friday.',
                'required_documents_checklist' => ['Updated CV', 'Cover Letter'],
            ],
            'is_published' => true,
        ]);

        $this->get(route('hub.show', $emailOpp->slug))
            ->assertOk()
            ->assertSee('Copperbelt Ventures')
            ->assertSee('Hybrid')
            ->assertSee('Kitwe, Zambia')
            ->assertSee('talent@copperbelt.test')
            ->assertSee('Updated CV')
            ->assertSee('Cover Letter')
            ->assertSee('Apply via Email');

        $externalOpp = HubPost::create([
            'author_id' => $employer->id,
            'title' => 'Graduate Cloud Trainee',
            'slug' => 'graduate-cloud-trainee',
            'type' => 'opportunity',
            'category' => 'Career',
            'opportunity_link' => 'https://careers.copperbelt.test/cloud-trainee',
            'extra' => [
                'opportunity_type' => 'Graduate Program',
                'provider' => 'Copperbelt Ventures',
                'application_mode' => 'external_link',
                'application_instructions' => 'Complete our 10-minute online questionnaire.',
            ],
            'is_published' => true,
        ]);

        $this->get(route('hub.show', $externalOpp->slug))
            ->assertOk()
            ->assertSee('https://careers.copperbelt.test/cloud-trainee')
            ->assertSee('Complete our 10-minute online questionnaire.');
    }

    public function test_guest_can_submit_custom_opportunity_form_with_documents_and_sends_both_emails(): void
    {
        Mail::fake();
        Storage::fake('local');

        $employer = User::factory()->create([
            'role' => 'employer',
            'email' => 'owner@thinkerhub.test',
            'company' => 'Thinker Labs',
            'is_active' => true,
        ]);

        $otherEmployer = User::factory()->create([
            'role' => 'employer',
            'email' => 'other@thinkerhub.test',
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $opp = HubPost::create([
            'author_id' => $employer->id,
            'title' => 'Backend Engineer Internship',
            'slug' => 'backend-engineer-internship',
            'type' => 'opportunity',
            'category' => 'Career',
            'excerpt' => '6-month paid engineering internship.',
            'content' => '<p>Build scalable Laravel &amp; PostgreSQL systems.</p>',
            'opportunity_deadline' => now()->addDays(10)->toDateString(),
            'extra' => [
                'opportunity_type' => 'Internship',
                'provider' => 'Thinker Labs',
                'application_mode' => 'platform_form',
                'notification_email' => 'recruiting@thinkerlabs.test',
                'form_fields' => [
                    ['label' => 'Portfolio URL', 'type' => 'url', 'placeholder' => 'https://github.com/you', 'required' => true],
                    ['label' => 'Experience Level', 'type' => 'select', 'options' => 'Student, Junior', 'required' => true],
                    ['label' => 'Confirm Availability', 'type' => 'checkbox', 'required' => true],
                ],
                'document_requests' => [
                    ['label' => 'CV Resume', 'accepted_types' => 'pdf', 'max_size_mb' => 5, 'required' => true],
                ],
            ],
            'is_published' => true,
        ]);

        $cvFile = UploadedFile::fake()->create('mulenga-cv.pdf', 250, 'application/pdf');

        // Guest (unauthenticated) loads and submits the custom form
        Livewire::test(HubShow::class, ['post' => $opp])
            ->assertSee('No account required')
            ->assertSee('Portfolio URL')
            ->assertSee('CV Resume')
            ->set('applicantName', 'Mulenga Banda')
            ->set('applicantEmail', 'mulenga.banda@example.com')
            ->set('applicantPhone', '+260977112233')
            ->set('applicationAnswers.portfolio_url', 'https://github.com/mulenga')
            ->set('applicationAnswers.experience_level', 'Junior')
            ->set('applicationAnswers.confirm_availability', true)
            ->set('applicationFiles.cv_resume', $cvFile)
            ->call('submitApplication')
            ->assertHasNoErrors()
            ->assertSee('Application Submitted Successfully');

        $application = HubOpportunityApplication::query()->where('hub_post_id', $opp->id)->first();
        $this->assertNotNull($application);
        $this->assertNull($application->user_id);
        $this->assertSame('Mulenga Banda', $application->applicant_name);
        $this->assertSame('mulenga.banda@example.com', $application->applicant_email);
        $this->assertSame('submitted', $application->status);
        $this->assertCount(3, $application->answers);
        $this->assertCount(1, $application->documents);
        Storage::disk('local')->assertExists($application->documents[0]['path']);

        // Both Applicant and Employer emails sent (HTML + Plain Text)
        Mail::assertSent(HubApplicationSubmittedMail::class, function (HubApplicationSubmittedMail $mail) use ($application): bool {
            return $mail->hasTo('mulenga.banda@example.com')
                && $mail->application->is($application)
                && str_contains($mail->render(), $application->reference_code);
        });

        Mail::assertSent(NewHubApplicationAlertMail::class, function (NewHubApplicationAlertMail $mail) use ($application): bool {
            return $mail->hasTo('recruiting@thinkerlabs.test')
                && $mail->application->is($application)
                && str_contains($mail->render(), 'Mulenga Banda');
        });

        // Owning Employer sees the submission in global Received Applications management page & per-listing inbox
        $this->actingAs($employer)
            ->get(route('filament.contributor.resources.received-applications.index'))
            ->assertOk()
            ->assertSee('Mulenga Banda')
            ->assertSee($application->reference_code)
            ->assertSee('Backend Engineer Internship');

        $this->actingAs($employer)
            ->get(route('filament.contributor.resources.hub-posts.applications', ['record' => $opp->id]))
            ->assertOk()
            ->assertSee('Mulenga Banda')
            ->assertSee($application->reference_code);

        // Single Download (attachment), Single Inline View (?inline=1), and Single-Applicant ZIP Download
        $downloadResponse = $this->actingAs($employer)
            ->get(route('hub.applications.document', ['application' => $application->id, 'index' => 0]));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));

        $viewResponse = $this->actingAs($employer)
            ->get(route('hub.applications.document', ['application' => $application->id, 'index' => 0, 'inline' => 1]));
        $viewResponse->assertOk();
        $this->assertStringContainsString('inline;', (string) $viewResponse->headers->get('Content-Disposition'));

        $zipResponse = $this->actingAs($employer)
            ->get(route('hub.applications.documents-zip', ['application' => $application->id]));
        $zipResponse->assertOk();
        $this->assertStringContainsString('application/zip', (string) $zipResponse->headers->get('Content-Type'));
        $zipBytes = $zipResponse->streamedContent();
        $this->assertStringStartsWith('PK', $zipBytes);

        $tmpZip = tempnam(sys_get_temp_dir(), 'hubzip');
        file_put_contents($tmpZip, $zipBytes);
        $zipArchive = new \ZipArchive();
        $this->assertTrue($zipArchive->open($tmpZip) === true);
        $this->assertSame(1, $zipArchive->numFiles);
        $this->assertStringContainsString('cv_resume_mulenga_cv.pdf', (string) $zipArchive->getNameIndex(0));
        $zipArchive->close();
        @unlink($tmpZip);

        // Other Employer is strictly blocked from accessing another employer's applicants & documents (single + ZIP)
        $this->actingAs($otherEmployer)
            ->get(route('filament.contributor.resources.hub-posts.applications', ['record' => $opp->id]))
            ->assertNotFound();

        $this->actingAs($otherEmployer)
            ->get(route('hub.applications.document', ['application' => $application->id, 'index' => 0, 'inline' => 1]))
            ->assertForbidden();

        $this->actingAs($otherEmployer)
            ->get(route('hub.applications.documents-zip', ['application' => $application->id]))
            ->assertForbidden();

        // Admin retains access to moderate/inspect applications
        $this->actingAs($admin)
            ->get(route('hub.applications.document', ['application' => $application->id, 'index' => 0]))
            ->assertOk();
    }

    public function test_expired_opportunity_blocks_submissions(): void
    {
        Mail::fake();

        $employer = User::factory()->create(['role' => 'employer', 'is_active' => true]);

        $expiredOpp = HubPost::create([
            'author_id' => $employer->id,
            'title' => 'Closed Engineering Fellowship',
            'slug' => 'closed-engineering-fellowship',
            'type' => 'opportunity',
            'category' => 'Scholarships',
            'opportunity_deadline' => now()->subDays(2)->toDateString(),
            'extra' => [
                'application_mode' => 'platform_form',
            ],
            'is_published' => true,
        ]);

        Livewire::test(HubShow::class, ['post' => $expiredOpp])
            ->assertSee('Applications for this opportunity have closed.')
            ->set('applicantName', 'Late Candidate')
            ->set('applicantEmail', 'late@example.com')
            ->call('submitApplication')
            ->assertSee('Applications for this opportunity have closed.');

        $this->assertDatabaseCount('hub_opportunity_applications', 0);
        Mail::assertNothingSent();
    }

    public function test_employer_can_update_application_status_to_interview_with_details(): void
    {
        $employer = User::factory()->create(['role' => 'employer', 'is_active' => true]);

        $opp = HubPost::create([
            'author_id' => $employer->id,
            'title' => 'Product Designer Internship',
            'slug' => 'product-designer-internship',
            'type' => 'opportunity',
            'category' => 'Career',
            'extra' => [
                'application_mode' => 'platform_form',
            ],
            'is_published' => true,
        ]);

        $application = HubOpportunityApplication::create([
            'hub_post_id' => $opp->id,
            'reference_code' => 'TH-2026-INTV99',
            'applicant_name' => 'Chanda Mwamba',
            'applicant_email' => 'chanda@example.com',
            'answers' => [
                ['key' => 'portfolio', 'label' => 'Portfolio URL', 'type' => 'url', 'value' => 'https://chanda.design'],
                ['key' => 'consent', 'label' => 'Available Immediately', 'type' => 'checkbox', 'value' => '1'],
            ],
            'status' => 'shortlisted',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('contributor'));

        $undoRepeaterFake = Repeater::fake();

        Livewire::actingAs($employer)
            ->test(ListReceivedApplications::class)
            ->callTableAction('update_status', $application, [
                'status' => 'interview',
                'interview_rounds_count' => 2,
                'interview_rounds' => [
                    [
                        'title' => 'First Screening',
                        'interview_type' => 'standard_oral',
                        'format' => 'online',
                        'platform' => 'zoom',
                        'meeting_link' => 'https://zoom.us/j/123456789',
                        'date' => '2026-12-15',
                        'time_slot' => '09:30 AM',
                        'timezone' => 'CAT',
                        'contact' => 'Grace Phiri · HR Manager',
                        'contact_details' => 'grace@zamtech.zm',
                        'instructions' => 'Join 5 minutes early.',
                    ],
                    [
                        'title' => 'Final Assessment',
                        'interview_type' => 'practical',
                        'format' => 'physical',
                        'location' => 'Plot 1245 Cairo Rd, Lusaka',
                        'map_url' => 'https://maps.google.com/?q=-15.4167,28.2833',
                        'date' => '2026-12-20',
                        'time_slot' => '02:30 PM',
                        'timezone' => 'CAT',
                        'contact' => 'Musonda Mwansa',
                        'contact_details' => '+260966554433',
                        'instructions' => 'Bring your portfolio and National ID.',
                    ],
                ],
                'reviewer_notes' => 'Strong portfolio.',
            ])
            ->assertHasNoTableActionErrors();

        $undoRepeaterFake();

        $application->refresh();

        $this->assertSame('interview', $application->status);
        $this->assertSame('Strong portfolio.', $application->reviewer_notes);
        $this->assertSame(2, $application->interview_details['rounds_count'] ?? null);
        $this->assertCount(2, $application->interview_details['rounds'] ?? []);
        $this->assertSame('09:30 AM, CAT', $application->interview_details['rounds'][0]['time']);
        $this->assertSame('02:30 PM, CAT', $application->interview_details['rounds'][1]['time']);
        $this->assertSame('standard_oral', $application->interview_details['rounds'][0]['interview_type']);
        $this->assertSame('online', $application->interview_details['rounds'][0]['format']);
        $this->assertSame('zoom', $application->interview_details['rounds'][0]['platform']);
        $this->assertSame('practical', $application->interview_details['rounds'][1]['interview_type']);
        $this->assertSame('physical', $application->interview_details['rounds'][1]['format']);
        $this->assertSame('Plot 1245 Cairo Rd, Lusaka', $application->interview_details['rounds'][1]['location']);

        $detailHtml = view('filament.hub.application-detail', ['application' => $application])->render();
        $this->assertStringContainsString('Interview Schedule', $detailHtml);
        $this->assertStringContainsString('2 Rounds', $detailHtml);
        $this->assertStringContainsString('Round 1 of 2', $detailHtml);
        $this->assertStringContainsString('Standard Oral', $detailHtml);
        $this->assertStringContainsString('Zoom', $detailHtml);
        $this->assertStringContainsString('Round 2 of 2', $detailHtml);
        $this->assertStringContainsString('Practical', $detailHtml);
        $this->assertStringContainsString('Physical', $detailHtml);
        $this->assertStringContainsString('Sync to Google Calendar', $detailHtml);
        $this->assertStringContainsString('https://calendar.google.com/calendar/render?', $detailHtml);
        $this->assertStringContainsString('Plot 1245 Cairo Rd, Lusaka', $detailHtml);
        $this->assertStringContainsString('Open in Google Maps', $detailHtml);
        $this->assertStringContainsString('Grace Phiri · HR Manager', $detailHtml);
        $this->assertStringContainsString('grace@zamtech.zm', $detailHtml);
        $this->assertStringContainsString('Yes', $detailHtml);
    }
}
