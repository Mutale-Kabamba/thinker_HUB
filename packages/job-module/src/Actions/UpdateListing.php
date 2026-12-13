<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Contracts\Auth\Authenticatable;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Events\ListingSubmitted;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;

/**
 * Update a listing's content. When approval is required and a non-admin edits:
 *  - a live or unpublished listing goes back to pending review and admins are alerted;
 *  - a listing already pending re-alerts admins, at most once per throttle window.
 * Applications already received are kept.
 */
class UpdateListing
{
    /** @param array<string, mixed> $data validated with Rules::listing(partial: true) */
    public function handle(JobListing $listing, array $data, ?Authenticatable $actor): JobListing
    {
        $listing->fill(array_intersect_key($data, array_flip(JobListing::CONTENT_ATTRIBUTES)));

        $contentChanged = $listing->isDirty(JobListing::CONTENT_ATTRIBUTES);
        $needsReview = $contentChanged
            && ! JobModule::isAdmin($actor)
            && config('job-module.require_approval', true);

        $previous = $listing->status;
        $alert = false;
        $reapproval = false;

        if ($needsReview) {
            if (in_array($previous, [ListingStatus::Published, ListingStatus::Unpublished, ListingStatus::Closed], true)) {
                $listing->status = ListingStatus::PendingReview;
                $listing->submitted_at = now();
                $listing->approved_at = null;
                $listing->approved_by = null;
                $alert = true;
                $reapproval = $previous === ListingStatus::Published;
                ApprovalAlerts::markSent($listing);
            } elseif ($previous === ListingStatus::PendingReview) {
                $alert = ApprovalAlerts::attempt($listing);
                $reapproval = true;
            } elseif ($previous === ListingStatus::Draft) {
                $listing->status = ListingStatus::PendingReview;
                $listing->submitted_at = now();
                $alert = ApprovalAlerts::attempt($listing);
            }
        }

        $listing->save();

        if ($alert) {
            ListingSubmitted::dispatch($listing, $reapproval, $actor);
        }

        return $listing;
    }
}
