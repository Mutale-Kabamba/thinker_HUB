<?php

namespace Thinker\JobModule\Filament\Resources\JobListings\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Thinker\JobModule\Filament\Resources\JobListings\JobListingResource;

class ListJobListings extends ListRecords
{
    protected static string $resource = JobListingResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
