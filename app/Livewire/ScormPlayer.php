<?php

namespace App\Livewire;

use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\ScormAttempt;
use App\Models\ScormPackage;
use App\Services\ScormPackageService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ScormPlayer extends Component
{
    public ScormPackage $package;
    public ?int $lessonId = null;
    public ?ScormAttempt $attempt = null;

    public function mount(ScormPackage $package, ?int $lessonId = null, ?ScormPackageService $scormService = null): void
    {
        $this->package = $package;
        $this->lessonId = $lessonId ?? $package->lesson_id;

        $user = Auth::user();
        if ($user) {
            $lesson = $this->lessonId ? Lesson::find($this->lessonId) : null;
            $this->attempt = ($scormService ?? app(ScormPackageService::class))
                ->startOrResumeAttempt($package, $user, $lesson);
        }
    }

    public function retakeAttempt(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $resolvedLessonId = $this->lessonId ?? $this->package->lesson_id;

        $latestNumber = (int) ScormAttempt::query()
            ->where('scorm_package_id', $this->package->id)
            ->where('user_id', $user->id)
            ->when($resolvedLessonId, fn ($q) => $q->where('lesson_id', $resolvedLessonId))
            ->max('attempt_number');

        $this->attempt = ScormAttempt::create([
            'scorm_package_id' => $this->package->id,
            'user_id' => $user->id,
            'lesson_id' => $resolvedLessonId,
            'tenant_id' => $this->package->tenant_id ?? $user->tenant_id,
            'attempt_number' => $latestNumber + 1,
            'lesson_status' => 'not attempted',
            'started_at' => now(),
        ]);

        $this->dispatch('scorm-attempt-reset', [
            'commitUrl' => route('scorm.commit', $this->attempt),
            'xapiUrl' => route('scorm.xapi', $this->attempt),
        ]);
    }

    public function render()
    {
        $lessonEntries = is_array($this->package->manifest_meta['lesson_entries'] ?? null)
            ? $this->package->manifest_meta['lesson_entries']
            : [];

        $lessonEntryPath = $this->lessonId
            ? ($lessonEntries[(string) $this->lessonId] ?? $lessonEntries[$this->lessonId] ?? null)
            : null;

        $launchUrl = $lessonEntryPath
            ? route('scorm.content', [
                'package' => $this->package->id,
                'path' => ltrim((string) $lessonEntryPath, '/'),
            ])
            : $this->package->launch_url;

        $resolvedLessonId = $this->lessonId ?? $this->package->lesson_id;
        $userId = Auth::id();
        $lessonCompletedInCourse = $userId && $resolvedLessonId
            ? LessonProgress::query()
                ->where('user_id', $userId)
                ->where('lesson_id', $resolvedLessonId)
                ->where('is_completed', true)
                ->exists()
            : false;

        $attemptCompleted = (bool) $this->attempt?->isCompletedOrPassed();
        $lessonCompleted = $attemptCompleted || $lessonCompletedInCourse;

        return view('livewire.scorm-player', [
            'launchUrl' => $launchUrl,
            'commitUrl' => $this->attempt ? route('scorm.commit', $this->attempt) : null,
            'xapiUrl' => $this->attempt ? route('scorm.xapi', $this->attempt) : null,
            'lessonCompleted' => $lessonCompleted,
        ]);
    }
}
