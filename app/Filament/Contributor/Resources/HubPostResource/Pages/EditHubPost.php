<?php

namespace App\Filament\Contributor\Resources\HubPostResource\Pages;

use App\Filament\Concerns\HandlesHubPostReapproval;
use App\Filament\Contributor\Resources\HubPostResource;
use App\Filament\Resources\Pages\BaseEditRecord;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;

class EditHubPost extends BaseEditRecord
{
    use HandlesHubPostReapproval;

    protected static string $resource = HubPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applications')
                ->label(fn (): string => 'View Applicants (' . $this->record->applications()->count() . ')')
                ->icon('heroicon-m-users')
                ->color('info')
                ->visible(fn (): bool => $this->record->type === 'opportunity')
                ->url(fn (): string => HubPostResource::getUrl('applications', ['record' => $this->record])),
            DeleteAction::make(),
        ];
    }
}
