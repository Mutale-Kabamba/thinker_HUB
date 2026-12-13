<?php

namespace Thinker\JobModule\Filament\Resources\JobListings\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Thinker\JobModule\Actions\UpdateListing;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Filament\Resources\JobListings\JobListingResource;

class EditJobListing extends EditRecord
{
    protected static string $resource = JobListingResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UpdateListing::class)->handle($record, $data, auth()->user());
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->record?->status === ListingStatus::PendingReview
            ? 'Saved. The listing is waiting for admin approval.'
            : 'Saved';
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
