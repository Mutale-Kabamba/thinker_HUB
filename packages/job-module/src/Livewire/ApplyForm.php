<?php

namespace Thinker\JobModule\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Thinker\JobModule\Actions\SubmitApplication;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;

/** <livewire:job-module.apply-form :listing="$listing" /> */
class ApplyForm extends Component
{
    use WithFileUploads;

    #[Locked]
    public int|string $listingId;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    /** @var array<string, mixed> */
    public array $answers = [];

    /** @var array<string, mixed> */
    public array $documents = [];

    /** Honeypot: hidden from people, filled by bots. */
    public string $website = '';

    public ?string $referenceCode = null;

    public bool $submitted = false;

    public function mount(JobListing $listing): void
    {
        $this->listingId = $listing->getKey();

        if ($user = Auth::user()) {
            $this->name = (string) ($user->name ?? '');
            $this->email = (string) ($user->email ?? '');
        }

        foreach ($listing->formSchema()->fields as $field) {
            $this->answers[$field->key] = $field->type === 'checkbox' ? false : '';
        }
    }

    protected function listing(): JobListing
    {
        return JobModule::model('listing')::query()->findOrFail($this->listingId);
    }

    public function submit(SubmitApplication $action): void
    {
        $this->resetErrorBag();
        $honeypot = (string) config('job-module.applications.honeypot_field', 'website');

        $application = $action->handle(
            $this->listing(),
            ['name' => $this->name, 'email' => $this->email, 'phone' => $this->phone, 'answers' => $this->answers, $honeypot => $this->website],
            array_filter($this->documents),
            Auth::user(),
            request()->ip(),
        );

        $this->submitted = true;
        $this->referenceCode = $application?->reference_code;
        $this->reset(['answers', 'documents']);
    }

    public function render()
    {
        $listing = $this->listing();

        return view('job-module::livewire.apply-form', [
            'listing' => $listing,
            'schema' => $listing->formSchema(),
            'open' => $listing->isAcceptingApplications(),
            'trackingUrl' => $this->referenceCode ? JobModule::trackingUrl($this->referenceCode) : null,
        ]);
    }
}
