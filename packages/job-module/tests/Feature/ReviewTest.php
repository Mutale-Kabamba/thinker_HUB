<?php

namespace Thinker\JobModule\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Thinker\JobModule\Models\ApplicationStatusEvent;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Notifications\ApplicationStatusUpdated;
use Thinker\JobModule\Tests\Fixtures\User;
use Thinker\JobModule\Tests\TestCase;

class ReviewTest extends TestCase
{
    protected User $employer;

    protected JobListing $listing;

    protected JobApplication $application;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->employer = $this->employer();
        $this->listing = $this->publishedListing($this->employer);
        $code = $this->post("/api/job-module/listings/{$this->listing->slug}/applications", [
            'name' => 'Ada', 'email' => 'ada@example.test',
            'answers' => ['why_do_you_want_this_role' => '=HYPERLINK("x")'],
            'documents' => ['cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')],
        ], ['Accept' => 'application/json'])->json('reference_code');
        $this->application = JobApplication::where('reference_code', $code)->firstOrFail();
    }

    protected function setStatus(array $payload)
    {
        return $this->actingAs($this->employer)->patchJson("/api/job-module/applications/{$this->application->id}/status", $payload);
    }

    public function test_inbox_is_limited_to_owner_and_admin(): void
    {
        $this->actingAs($this->employer)->getJson("/api/job-module/listings/{$this->listing->id}/applications")
            ->assertOk()->assertJsonCount(1, 'data');

        $stranger = $this->employer();
        $this->actingAs($stranger)->getJson("/api/job-module/listings/{$this->listing->id}/applications")->assertForbidden();
        $this->actingAs($stranger)->getJson("/api/job-module/applications/{$this->application->id}")->assertForbidden();
        $doc = $this->application->documents->first();
        $this->actingAs($stranger)->get("/api/job-module/applications/{$this->application->id}/documents/{$doc->id}")->assertForbidden();
        $this->actingAs($stranger)->get("/api/job-module/applications/{$this->application->id}/documents.zip")->assertForbidden();
        $this->actingAs($stranger)->get("/api/job-module/listings/{$this->listing->id}/applications.csv")->assertForbidden();

        $this->actingAs($this->admin())->getJson("/api/job-module/applications/{$this->application->id}")->assertOk();
    }

    public function test_shortlist_emails_applicant_without_notes_and_records_an_event(): void
    {
        $this->setStatus(['status' => 'shortlisted', 'reviewer_notes' => 'Strong but pricey'])
            ->assertOk()
            ->assertJsonPath('data.status', 'shortlisted')
            ->assertJsonPath('meta.notified', true);

        Notification::assertSentOnDemand(ApplicationStatusUpdated::class, function ($n, $channels, $notifiable) {
            $html = (string) $n->toMail($notifiable)->render();

            return $notifiable->routes['mail'] === 'ada@example.test'
                && ! str_contains($html, 'Strong but pricey')
                && str_contains($n->subjectLine(), 'Shortlisted');
        });

        $event = ApplicationStatusEvent::firstOrFail();
        $this->assertSame(['submitted', 'shortlisted', true], [$event->from_status, $event->to_status, $event->notified]);
    }

    public function test_notify_off_and_back_to_submitted_send_nothing(): void
    {
        $this->setStatus(['status' => 'under_review', 'notify_applicant' => false])->assertOk()->assertJsonPath('meta.notified', false);
        $this->setStatus(['status' => 'submitted'])->assertOk()->assertJsonPath('meta.notified', false);

        Notification::assertSentOnDemandTimes(ApplicationStatusUpdated::class, 0);
    }

    public function test_interview_rounds_calendar_links_and_schedule_updates(): void
    {
        $rounds = [
            ['interview_type' => 'standard_oral', 'format' => 'online', 'date' => '2026-12-20', 'time_slot' => '09:30 AM', 'timezone' => 'CAT', 'meeting_link' => 'https://zoom.us/j/1'],
            ['interview_type' => 'practical', 'format' => 'physical', 'date' => '2026-12-22', 'time_slot' => '02:00 PM', 'location' => 'Acme HQ'],
        ];

        $this->setStatus(['status' => 'interview', 'interview_rounds' => $rounds])
            ->assertOk()
            ->assertJsonCount(2, 'data.interview_rounds')
            ->assertJsonPath('data.interview_rounds.0.platform', 'zoom');

        Notification::assertSentOnDemandTimes(ApplicationStatusUpdated::class, 1);
        Notification::assertSentOnDemand(ApplicationStatusUpdated::class, function ($n, $channels, $notifiable) {
            $html = (string) $n->toMail($notifiable)->render();

            return substr_count($html, 'calendar.google.com') === 2 && str_contains($html, 'Round 2 of 2');
        });

        // Unchanged save: no email.
        $this->setStatus(['status' => 'interview', 'interview_rounds' => $rounds])->assertJsonPath('meta.notified', false);
        Notification::assertSentOnDemandTimes(ApplicationStatusUpdated::class, 1);

        // Date changed: "schedule updated" email.
        $rounds[1]['date'] = '2026-12-23';
        $this->setStatus(['status' => 'interview', 'interview_rounds' => $rounds])->assertJsonPath('meta.notified', true);
        Notification::assertSentOnDemandTimes(ApplicationStatusUpdated::class, 2);
        Notification::assertSentOnDemand(ApplicationStatusUpdated::class, fn ($n) => $n->scheduleUpdate && str_contains($n->subjectLine(), 'Interview schedule updated'));
    }

    public function test_signed_in_applicant_also_gets_in_app_notification(): void
    {
        $user = $this->employer(['email' => 'ada-user@example.test']);
        $this->application->update(['user_id' => $user->id]);

        $this->setStatus(['status' => 'accepted'])->assertOk();

        Notification::assertSentTo($user, ApplicationStatusUpdated::class, fn ($n, $channels) => $channels === ['database']);
    }

    public function test_csv_export_escapes_formulas_and_zip_contains_files(): void
    {
        $csv = $this->actingAs($this->employer)->get("/api/job-module/listings/{$this->listing->id}/applications.csv");
        $csv->assertOk();
        $body = $csv->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $body);
        $this->assertStringContainsString('"Reference Code","Applicant Name",Email,Phone,Status,"Applied At"', $body);

        $zip = $this->actingAs($this->employer)->get("/api/job-module/listings/{$this->listing->id}/documents.zip");
        $zip->assertOk();
        $archive = new \ZipArchive;
        $archive->open($zip->baseResponse->getFile()->getPathname());
        $this->assertSame(1, $archive->numFiles);
        $this->assertStringEndsWith('CV - cv.pdf', $archive->getNameIndex(0));
        $archive->close();
    }
}
