<?php

namespace Thinker\JobModule\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Notifications\ApplicationConfirmation;
use Thinker\JobModule\Notifications\ApplicationReceived;
use Thinker\JobModule\Tests\TestCase;

class ApplyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();
    }

    protected function apply(string $slug, array $overrides = [], ?array $files = null, string $ip = '10.0.0.1')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->post("/api/job-module/listings/{$slug}/applications", $overrides + [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'answers' => ['why_do_you_want_this_role' => 'I love code.'],
            'documents' => $files ?? ['cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')],
        ], ['Accept' => 'application/json']);
    }

    public function test_guest_applies_with_documents_and_both_emails_are_sent(): void
    {
        $listing = $this->publishedListing(null, ['notification_email' => 'hr@acme.test']);

        $response = $this->apply($listing->slug)->assertCreated();
        $code = $response->json('reference_code');
        $this->assertMatchesRegularExpression('/^JM-\d{4}-[A-Z0-9]{6}$/', $code);

        $application = JobApplication::where('reference_code', $code)->firstOrFail();
        $this->assertSame('submitted', $application->status->value);
        $this->assertSame('Why do you want this role?', $application->answers[0]['label']);
        $this->assertCount(1, $application->documents);
        Storage::disk('local')->assertExists($application->documents->first()->path);
        $this->assertStringStartsWith('job-module/applications/'.$listing->id.'/', $application->documents->first()->path);

        Notification::assertSentOnDemand(ApplicationReceived::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'hr@acme.test');
        Notification::assertSentOnDemand(ApplicationConfirmation::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'ada@example.test');
    }

    public function test_invalid_answers_and_files_are_rejected_per_field(): void
    {
        $listing = $this->publishedListing();

        $this->apply($listing->slug, ['answers' => ['portfolio' => 'not a url']], [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['answers.why_do_you_want_this_role', 'answers.portfolio', 'documents.cv']);

        $this->apply($listing->slug, [], ['cv' => UploadedFile::fake()->create('cv.exe', 10)])
            ->assertStatus(422)->assertJsonValidationErrors(['documents.cv']);

        $this->apply($listing->slug, [], ['cv' => UploadedFile::fake()->create('cv.pdf', 3000, 'application/pdf')])
            ->assertStatus(422)->assertJsonValidationErrors(['documents.cv']);

        $this->assertSame(0, JobApplication::count());
    }

    public function test_deadline_is_inclusive_and_expired_or_hidden_listings_refuse(): void
    {
        $today = $this->publishedListing(null, ['deadline' => now()->toDateString()]);
        $this->apply($today->slug)->assertCreated();

        $past = $this->publishedListing(null, ['deadline' => now()->subDay()->toDateString()]);
        $this->apply($past->slug, ['email' => 'b@example.test'])->assertStatus(422)->assertJsonValidationErrors(['listing']);

        $email = $this->publishedListing(null, ['application_mode' => 'email', 'application_email' => 'jobs@acme.test']);
        $this->apply($email->slug, ['email' => 'c@example.test'])->assertStatus(422);

        $pending = $this->publishedListing(null, ['status' => 'pending_review']);
        $this->apply($pending->slug, ['email' => 'd@example.test'])->assertNotFound();
    }

    public function test_duplicates_are_blocked_by_default_and_allowed_when_configured(): void
    {
        $listing = $this->publishedListing();
        $this->apply($listing->slug)->assertCreated();
        $this->apply($listing->slug, ['email' => 'ADA@example.test'])->assertStatus(422)->assertJsonValidationErrors(['email']);

        config(['job-module.applications.duplicates' => 'warn']);
        $this->apply($listing->slug)->assertCreated();
        Notification::assertSentOnDemand(ApplicationReceived::class, fn ($n) => $n->duplicate === true);
    }

    public function test_rate_limit_and_honeypot(): void
    {
        $listing = $this->publishedListing();

        for ($i = 1; $i <= 5; $i++) {
            $this->apply($listing->slug, ['email' => "user{$i}@example.test"])->assertCreated();
        }
        $this->apply($listing->slug, ['email' => 'user6@example.test'])->assertStatus(422)->assertJsonValidationErrors(['email']);
        $this->apply($listing->slug, ['email' => 'user7@example.test'], null, '10.0.0.2')->assertCreated();

        $this->apply($listing->slug, ['email' => 'bot@example.test', 'website' => 'http://spam'], null, '10.0.0.3')
            ->assertCreated()->assertJsonMissing(['reference_code']);
        $this->assertFalse(JobApplication::where('applicant_email', 'bot@example.test')->exists());
    }

    public function test_deleting_an_application_deletes_its_files(): void
    {
        $listing = $this->publishedListing();
        $code = $this->apply($listing->slug)->json('reference_code');
        $application = JobApplication::where('reference_code', $code)->firstOrFail();
        $path = $application->documents->first()->path;

        $application->delete();
        Storage::disk('local')->assertMissing($path);

        $code2 = $this->apply($listing->slug, ['email' => 'z@example.test'])->json('reference_code');
        $path2 = JobApplication::where('reference_code', $code2)->firstOrFail()->documents->first()->path;
        $listing->forceDelete();
        Storage::disk('local')->assertMissing($path2);
        $this->assertSame(0, JobApplication::count());
    }
}
