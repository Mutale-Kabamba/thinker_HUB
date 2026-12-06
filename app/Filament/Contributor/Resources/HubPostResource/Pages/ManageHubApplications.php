<?php

namespace App\Filament\Contributor\Resources\HubPostResource\Pages;

use App\Filament\Contributor\Resources\HubPostResource;
use App\Filament\Resources\HubPosts\Pages\Concerns\InteractsWithHubApplicationsPage;
use Filament\Resources\Pages\ManageRelatedRecords;

class ManageHubApplications extends ManageRelatedRecords
{
    use InteractsWithHubApplicationsPage;

    protected static string $resource = HubPostResource::class;

    protected static string $relationship = 'applications';
}
