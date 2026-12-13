<?php

namespace App\Filament\Contributor\Resources\HubPostResource\Pages;

use App\Filament\Contributor\Resources\HubPostResource;
use App\Filament\Resources\Pages\BaseCreateRecord;

class CreateHubPost extends BaseCreateRecord
{
    protected static string $resource = HubPostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $data['author_id'] = $user?->id;

        // Employers strictly create Opportunity listings; default other roles cleanly
        if ($user?->isEmployer()) {
            $data['type'] = 'opportunity';
        } elseif (empty($data['type'])) {
            if ($user?->isBlogger()) {
                $data['type'] = 'blog';
            } elseif ($user?->isResearcher()) {
                $data['type'] = 'tip_trick';
            }
        }

        if (! ($user?->isAdmin() ?? false)) {
            $data['is_published'] = false;
        }

        return $data;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return (auth()->user()?->isAdmin() ?? false)
            ? parent::getCreatedNotificationTitle()
            : "Submitted for review. You'll be notified when an admin approves it.";
    }
}
