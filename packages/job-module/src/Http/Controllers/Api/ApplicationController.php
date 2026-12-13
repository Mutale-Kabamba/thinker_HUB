<?php

namespace Thinker\JobModule\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Thinker\JobModule\Actions\ChangeApplicationStatus;
use Thinker\JobModule\Actions\SubmitApplication;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Http\Resources\ApplicationResource;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Support\Rules;

class ApplicationController extends Controller
{
    /** Public: apply to a published listing (multipart). */
    public function store(Request $request, string $slug, SubmitApplication $action): JsonResponse
    {
        /** @var JobListing $listing */
        $listing = JobModule::model('listing')::query()->where('slug', $slug)->firstOrFail();
        abort_unless($listing->isPubliclyVisible(), 404);

        $application = $action->handle(
            $listing,
            $request->except('documents'),
            (array) $request->file('documents', []),
            $request->user(),
            $request->ip(),
        );

        // Honeypot filled: look successful, store nothing.
        if ($application === null) {
            return response()->json(['message' => 'Application received.'], 201);
        }

        return response()->json([
            'message' => 'Application received.',
            'reference_code' => $application->reference_code,
        ], 201);
    }

    public function index(Request $request, int|string $listing): AnonymousResourceCollection
    {
        $model = $this->listing($listing);
        $this->authorize('viewApplications', $model);

        return ApplicationResource::collection(
            $model->applications()
                ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
                ->with('documents')
                ->latest('id')
                ->paginate(min(100, max(1, (int) $request->query('per_page', 25))))
        );
    }

    public function show(int|string $application): ApplicationResource
    {
        $model = $this->application($application);
        $this->authorize('view', $model);

        return new ApplicationResource($model->load(['documents', 'interviewRounds']));
    }

    public function updateStatus(Request $request, int|string $application, ChangeApplicationStatus $action): JsonResponse
    {
        $model = $this->application($application);
        $this->authorize('update', $model);
        $data = $request->validate(Rules::statusChange());

        $options = ['notify_applicant' => $request->boolean('notify_applicant', true)];
        if ($request->exists('reviewer_notes')) {
            $options['reviewer_notes'] = $data['reviewer_notes'] ?? null;
        }
        if ($request->exists('interview_rounds')) {
            $options['interview_rounds'] = $data['interview_rounds'] ?? [];
        }

        $result = $action->handle($model, $data['status'], $request->user(), $options);

        return (new ApplicationResource($model->fresh(['documents', 'interviewRounds'])))
            ->additional(['meta' => $result])
            ->response();
    }

    public function destroy(int|string $application): JsonResponse
    {
        $model = $this->application($application);
        $this->authorize('delete', $model);
        $model->delete();

        return response()->json(null, 204);
    }
}
