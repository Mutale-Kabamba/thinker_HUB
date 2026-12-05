<?php

namespace App\Filament\Concerns;

use Filament\Notifications\Notification;

trait HandlesHubPostReapproval
{
    protected bool $wasPublishedBeforeSave = false;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();

        if (! ($user?->isAdmin() ?? false)) {
            $this->wasPublishedBeforeSave = (bool) $this->record->is_published;
            $data['is_published'] = false;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->wasPublishedBeforeSave && ! (auth()->user()?->isAdmin() ?? false)) {
            Notification::make()
                ->title('Re-Approval Required')
                ->body('Your changes were saved. Because this post was already published, an Admin must review and approve it again before it appears publicly.')
                ->warning()
                ->persistent()
                ->send();
        }
    }
}
