<?php

namespace Thinker\JobModule\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Thinker\JobModule\Actions\ApproveListing;
use Thinker\JobModule\Actions\SubmitListing;
use Thinker\JobModule\Actions\UnpublishListing;
use Thinker\JobModule\Actions\UpdateListing;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Http\Resources\ListingResource;
use Thinker\JobModule\Models\JobListing;
use Thinker\JobModule\Support\Rules;

class ListingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $q = trim((string) $request->query('q', ''));

        $listings = JobModule::model('listing')::query()
            ->published()
            ->when($request->filled('type'), fn ($query) => $query->where('opportunity_type', $request->query('type')))
            ->when($request->filled('work_mode'), fn ($query) => $query->where('work_mode', $request->query('work_mode')))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('title', 'like', "%{$q}%")
                ->orWhere('organization', 'like', "%{$q}%")
                ->orWhere('summary', 'like', "%{$q}%")))
            ->latest('approved_at')
            ->latest('id')
            ->paginate(min(50, max(1, (int) $request->query('per_page', 15))));

        return ListingResource::collection($listings);
    }

    public function show(string $slug): ListingResource
    {
        /** @var JobListing $listing */
        $listing = JobModule::model('listing')::query()->where('slug', $slug)->firstOrFail();
        abort_unless($listing->isPubliclyVisible(), 404);

        return new ListingResource($listing);
    }

    public function pending(Request $request): AnonymousResourceCollection
    {
        abort_unless(JobModule::isAdmin($request->user()), 403);

        return ListingResource::collection(
            JobModule::model('listing')::query()->pendingReview()->oldest('submitted_at')->paginate(50)
        );
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        return ListingResource::collection(
            JobModule::model('listing')::query()->ownedBy($request->user())->withCount('applications')->latest('id')->paginate(50)
        );
    }

    public function store(Request $request, SubmitListing $action): JsonResponse
    {
        $this->authorize('create', JobModule::model('listing'));
        $data = $request->validate(Rules::listing());

        return (new ListingResource($action->handle($request->user(), $data)))->response()->setStatusCode(201);
    }

    public function update(Request $request, int|string $listing, UpdateListing $action): ListingResource
    {
        $model = $this->listing($listing);
        $this->authorize('update', $model);
        $data = $request->validate(Rules::listing(partial: true));

        return new ListingResource($action->handle($model, $data, $request->user()));
    }

    public function approve(Request $request, int|string $listing, ApproveListing $action): ListingResource
    {
        $model = $this->listing($listing);
        $this->authorize('approve', $model);

        return new ListingResource($action->handle($model, $request->user()));
    }

    public function unpublish(Request $request, int|string $listing, UnpublishListing $action): ListingResource
    {
        $model = $this->listing($listing);
        $this->authorize('unpublish', $model);

        return new ListingResource($action->handle($model, $request->user()));
    }

    public function destroy(int|string $listing): JsonResponse
    {
        $model = $this->listing($listing);
        $this->authorize('delete', $model);
        $model->delete();

        return response()->json(null, 204);
    }
}
