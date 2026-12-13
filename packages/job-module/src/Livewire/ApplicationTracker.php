<?php

namespace Thinker\JobModule\Livewire;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Http\Resources\TrackingResource;

/** <livewire:job-module.tracker /> — reads ?code= from the URL. */
class ApplicationTracker extends Component
{
    #[Url(as: 'code')]
    public string $code = '';

    public string $email = '';

    /** @var array<string, mixed>|null */
    public ?array $result = null;

    public bool $notFound = false;

    public function track(): void
    {
        $requireEmail = (bool) config('job-module.tracking.require_email', true);
        $this->validate([
            'code' => ['required', 'string', 'max:32'],
            'email' => [$requireEmail ? 'required' : 'nullable', 'email', 'max:190'],
        ]);

        $key = 'job-module-track:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('code', 'Too many lookups. Please wait a minute.');

            return;
        }
        RateLimiter::hit($key, 60);

        $application = JobModule::model('application')::query()
            ->whereReference($this->code)
            ->when($requireEmail || $this->email !== '', fn ($q) => $q->whereRaw('LOWER(applicant_email) = ?', [Str::lower(trim($this->email))]))
            ->with(['listing', 'interviewRounds'])
            ->first();

        $this->notFound = $application === null;
        $this->result = $application ? json_decode((new TrackingResource($application))->toJson(), true) : null;
    }

    public function render()
    {
        return view('job-module::livewire.tracker');
    }
}
