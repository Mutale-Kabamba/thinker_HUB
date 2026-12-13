<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Database\Eloquent\Model;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Events\ListingSubmitted;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;

/**
 * Create a listing. Admins (or every poster, when approval is off) publish straight away;
 * everyone else goes to pending review and admins are alerted.
 */
class SubmitListing
{
    /** @param array<string, mixed> $data validated with Rules::listing() */
    public function handle(Model $owner, array $data): JobListing
    {
        $modelClass = JobModule::model('listing');
        $isAdmin = JobModule::isAdmin($owner);
        $needsReview = ! $isAdmin && config('job-module.require_approval', true);

        /** @var JobListing $listing */
        $listing = new $modelClass;
        $listing->fill(array_intersect_key($data, array_flip(JobListing::CONTENT_ATTRIBUTES)));
        $listing->owner()->associate($owner);
        $listing->submitted_at = now();

        if ($needsReview) {
            $listing->status = ListingStatus::PendingReview;
        } else {
            $listing->status = ListingStatus::Published;
            $listing->approved_at = now();
            $listing->approved_by = $isAdmin ? $owner->getKey() : null;
        }

        $listing->save();

        if ($needsReview) {
            ApprovalAlerts::markSent($listing);
            ListingSubmitted::dispatch($listing, false, $owner);
        }

        return $listing;
    }
}
