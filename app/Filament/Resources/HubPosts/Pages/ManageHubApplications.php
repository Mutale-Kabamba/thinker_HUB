<?php

namespace App\Filament\Resources\HubPosts\Pages;

use App\Filament\Resources\HubPosts\HubPostResource;
use App\Filament\Resources\HubPosts\Pages\Concerns\InteractsWithHubApplicationsPage;
use Filament\Resources\Pages\ManageRelatedRecords;

class ManageHubApplications extends ManageRelatedRecords
{
    use InteractsWithHubApplicationsPage;

    protected static string $resource = HubPostResource::class;

    protected static string $relationship = 'applications';
}
