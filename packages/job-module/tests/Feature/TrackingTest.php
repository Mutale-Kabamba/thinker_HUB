<?php

namespace Thinker\JobModule\Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Thinker\JobModule\Actions\ChangeApplicationStatus;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Tests\TestCase;

class TrackingTest extends TestCase
{
    public function test_tracking_needs_code_and_email_and_hides_private_data(): void
    {
        Notification::fake();
        $listing = $this->publishedListing();
        $application = new JobApplication(['applicant_name' => 'Ada', 'applicant_email' => 'ada@example.test', 'answers' => [], 'reviewer_notes' => 'secret note']);
        $application->job_listing_id = $listing->id;
        $application->save();

        app(ChangeApplicationStatus::class)->handle($application, 'interview', null, [
            'reviewer_notes' => 'secret note',
            'interview_rounds' => [['date' => '2026-12-20', 'time_slot' => '10:00 AM', 'location' => 'HQ']],
        ]);

        $this->postJson('/api/job-module/track', ['reference_code' => strtolower($application->reference_code), 'email' => 'ADA@example.test'])
            ->assertOk()
            ->assertJsonPath('data.status', 'interview')
            ->assertJsonPath('data.listing.title', 'Junior Developer')
            ->assertJsonCount(1, 'data.interview_rounds')
            ->assertJsonMissingPath('data.reviewer_notes')
            ->assertJsonMissingPath('data.answers')
            ->assertDontSee('secret note');

        $this->postJson('/api/job-module/track', ['reference_code' => $application->reference_code, 'email' => 'other@example.test'])->assertNotFound();
        $this->postJson('/api/job-module/track', ['reference_code' => $application->reference_code])->assertStatus(422);

        config(['job-module.tracking.require_email' => false]);
        $this->postJson('/api/job-module/track', ['reference_code' => $application->reference_code])->assertOk();
    }
}
