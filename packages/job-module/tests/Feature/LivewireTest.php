<?php

namespace Thinker\JobModule\Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Thinker\JobModule\JobModuleServiceProvider;
use Thinker\JobModule\Livewire\ApplicationTracker;
use Thinker\JobModule\Livewire\ApplyForm;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Tests\TestCase;

class LivewireTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [LivewireServiceProvider::class, JobModuleServiceProvider::class];
    }

    public function test_apply_form_submits_and_shows_reference_code(): void
    {
        Storage::fake('local');
        Notification::fake();
        $listing = $this->publishedListing();

        Livewire::test(ApplyForm::class, ['listing' => $listing])
            ->assertSee('Why do you want this role?')
            ->call('submit')
            ->assertHasErrors(['name', 'email', 'answers.why_do_you_want_this_role', 'documents.cv'])
            ->set('name', 'Ada')
            ->set('email', 'ada@example.test')
            ->set('answers.why_do_you_want_this_role', 'Because.')
            ->set('documents.cv', UploadedFile::fake()->create('cv.pdf', 20, 'application/pdf'))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSee('Application received');

        $application = JobApplication::firstOrFail();
        $this->assertCount(1, $application->documents);
    }

    public function test_tracker_finds_by_code_and_email(): void
    {
        $listing = $this->publishedListing();
        $application = new JobApplication(['applicant_name' => 'Ada', 'applicant_email' => 'ada@example.test']);
        $application->job_listing_id = $listing->id;
        $application->save();

        Livewire::test(ApplicationTracker::class)
            ->set('code', $application->reference_code)
            ->set('email', 'wrong@example.test')
            ->call('track')
            ->assertSee('No application matches')
            ->set('email', 'ada@example.test')
            ->call('track')
            ->assertSee('Junior Developer')
            ->assertSee('Submitted');
    }
}
