<?php

namespace Thinker\JobModule\Filament\Resources\JobApplications\Pages;

use Filament\Resources\Pages\ListRecords;
use Thinker\JobModule\Filament\Resources\JobApplications\JobApplicationResource;

class ListJobApplications extends ListRecords
{
    protected static string $resource = JobApplicationResource::class;
}
