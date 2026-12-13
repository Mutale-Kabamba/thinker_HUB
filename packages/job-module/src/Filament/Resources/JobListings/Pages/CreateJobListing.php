<?php

namespace Thinker\JobModule\Filament\Resources\JobListings\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Thinker\JobModule\Actions\SubmitListing;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Filament\Resources\JobListings\JobListingResource;

class CreateJobListing extends CreateRecord
{
    protected static string $resource = JobListingResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(SubmitListing::class)->handle(auth()->user(), $data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->record?->status === ListingStatus::PendingReview
            ? "Submitted for review. You'll be notified when an admin approves it."
            : 'Listing published';
    }
}
