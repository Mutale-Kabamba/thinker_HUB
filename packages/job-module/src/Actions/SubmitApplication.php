<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Enums\DuplicatePolicy;
use Thinker\JobModule\Events\ApplicationSubmitted;
use Thinker\JobModule\Exceptions\JobModuleException;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Services\ApplicationDocumentStore;

/**
 * Apply to a listing through the platform form.
 *
 * Input: name, email, phone, answers[key], and the honeypot field. Files: documents[key] => UploadedFile.
 * Returns null when the honeypot was filled (the submission is dropped silently).
 *
 * @throws \Illuminate\Validation\ValidationException
 */
class SubmitApplication
{
    public function __construct(protected ApplicationDocumentStore $store) {}

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, UploadedFile|null>  $files
     */
    public function handle(JobListing $listing, array $input, array $files = [], ?Authenticatable $user = null, ?string $ip = null): ?JobApplication
    {
        if (! $listing->isAcceptingApplications()) {
            throw JobModuleException::closed();
        }

        $honeypot = (string) config('job-module.applications.honeypot_field', 'website');
        if ($honeypot !== '' && filled($input[$honeypot] ?? null)) {
            return null;
        }

        $schema = $listing->formSchema();
        $payload = [
            'name' => $input['name'] ?? null,
            'email' => $input['email'] ?? null,
            'phone' => $input['phone'] ?? null,
            'answers' => (array) ($input['answers'] ?? []),
            'documents' => array_filter($files, fn ($f) => $f instanceof UploadedFile),
        ];

        $validated = Validator::make($payload, $schema->rules(), [], $schema->attributes())->validate();

        // Validation runs first, then the attempt is counted.
        $limit = (array) config('job-module.applications.rate_limit', []);
        $key = 'job-module-apply:'.$listing->getKey().':'.($ip ?? 'unknown');
        $max = max(1, (int) ($limit['max_attempts'] ?? 5));
        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw JobModuleException::tooManyAttempts(RateLimiter::availableIn($key));
        }
        RateLimiter::hit($key, max(1, (int) ($limit['decay_minutes'] ?? 10)) * 60);

        $email = Str::lower(trim((string) $validated['email']));
        $policy = DuplicatePolicy::tryFrom((string) config('job-module.applications.duplicates', 'block')) ?? DuplicatePolicy::Block;
        $duplicate = $policy !== DuplicatePolicy::Allow
            && $listing->applications()->whereRaw('LOWER(applicant_email) = ?', [$email])->exists();

        if ($duplicate && $policy === DuplicatePolicy::Block) {
            throw JobModuleException::duplicate();
        }

        $storedPaths = [];

        try {
            $application = DB::transaction(function () use ($listing, $validated, $email, $user, $schema, $payload, &$storedPaths): JobApplication {
                $modelClass = JobModule::model('application');

                /** @var JobApplication $application */
                $application = new $modelClass([
                    'user_id' => $user?->getAuthIdentifier(),
                    'applicant_name' => trim((string) $validated['name']),
                    'applicant_email' => $email,
                    'applicant_phone' => filled($validated['phone'] ?? null) ? trim((string) $validated['phone']) : null,
                    'answers' => $schema->snapshotAnswers((array) ($validated['answers'] ?? [])),
                    'status' => ApplicationStatus::Submitted,
                ]);
                $application->job_listing_id = $listing->getKey();
                $application->save();

                foreach ($schema->documents as $request) {
                    $file = $payload['documents'][$request->key] ?? null;
                    if ($file instanceof UploadedFile) {
                        $document = $this->store->store($file, $application, $request);
                        $storedPaths[] = [$document->disk, $document->path];
                    }
                }

                return $application;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as [$disk, $path]) {
                rescue(fn () => \Illuminate\Support\Facades\Storage::disk($disk)->delete($path), report: false);
            }

            throw $e;
        }

        $application->setRelation('listing', $listing);

        ApplicationSubmitted::dispatch($application, $duplicate);

        return $application;
    }
}
