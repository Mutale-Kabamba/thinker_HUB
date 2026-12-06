<?php

namespace App\Filament\Resources\HubPosts\Tables;

use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use App\Services\HubApplicationDocumentService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class HubApplicationsTable
{
    public static function configure(Table $table, bool $withOpportunityColumn = false): Table
    {
        return $table
            ->recordTitleAttribute('applicant_name')
            ->columns([
                TextColumn::make('reference_code')
                    ->label('Ref')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('post.title')
                    ->label('Opportunity')
                    ->visible($withOpportunityColumn)
                    ->limit(38)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('applicant_name')
                    ->label('Applicant')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('applicant_email')
                    ->label('Email')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('applicant_phone')
                    ->label('Phone')
                    ->placeholder('—')
                    ->visibleFrom('md'),

                TextColumn::make('documents_count')
                    ->label('Docs')
                    ->state(fn (HubOpportunityApplication $record): int => is_array($record->documents) ? count($record->documents) : 0)
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'info' : 'gray'),

                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => HubOpportunityApplication::STATUSES[$state] ?? ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        'accepted' => 'success',
                        'shortlisted', 'interview' => 'info',
                        'under_review' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Applied')
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters(array_values(array_filter([
                $withOpportunityColumn
                    ? SelectFilter::make('hub_post_id')
                        ->label('Opportunity')
                        ->options(fn (): array => HubPost::query()
                            ->where('author_id', auth()->id())
                            ->where('type', 'opportunity')
                            ->orderByDesc('id')
                            ->pluck('title', 'id')
                            ->toArray())
                        ->searchable()
                    : null,
                SelectFilter::make('status')
                    ->options(HubOpportunityApplication::STATUSES),
            ])))
            ->recordActions([
                ActionGroup::make([
                    Action::make('inspect')
                        ->label('View & Download Docs')
                        ->icon('heroicon-m-document-magnifying-glass')
                        ->modalHeading(fn (HubOpportunityApplication $record): string => $record->applicant_name . ' (' . $record->reference_code . ')')
                        ->modalWidth('2xl')
                        ->modalContent(fn (HubOpportunityApplication $record) => view('filament.hub.application-detail', ['application' => $record]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close'),

                    Action::make('download_zip')
                        ->label('Download All Docs (ZIP)')
                        ->icon('heroicon-m-archive-box-arrow-down')
                        ->color('info')
                        ->visible(fn (HubOpportunityApplication $record): bool => is_array($record->documents) && count($record->documents) > 0)
                        ->url(fn (HubOpportunityApplication $record): string => route('hub.applications.documents-zip', $record))
                        ->openUrlInNewTab(),

                    Action::make('update_status')
                        ->label('Update Status & Notes')
                        ->icon('heroicon-m-check-badge')
                        ->color('success')
                        ->fillForm(fn (HubOpportunityApplication $record): array => [
                            'status' => $record->status,
                            'reviewer_notes' => $record->reviewer_notes,
                        ])
                        ->schema([
                            Select::make('status')
                                ->options(HubOpportunityApplication::STATUSES)
                                ->required(),
                            Textarea::make('reviewer_notes')
                                ->label('Private Reviewer Notes')
                                ->rows(3),
                        ])
                        ->action(function (HubOpportunityApplication $record, array $data): void {
                            $record->update([
                                'status' => (string) $data['status'],
                                'reviewer_notes' => $data['reviewer_notes'] ?? null,
                                'reviewed_at' => now(),
                            ]);

                            Notification::make()
                                ->title('Application status updated.')
                                ->success()
                                ->send();
                        }),

                    DeleteAction::make(),
                ])
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('download_bulk_zip')
                        ->label('Download Documents (ZIP)')
                        ->icon('heroicon-m-archive-box-arrow-down')
                        ->color('info')
                        ->action(function (Collection $records) {
                            $response = HubApplicationDocumentService::downloadZip($records, 'Selected_Applicant_Documents');

                            if (! $response) {
                                Notification::make()
                                    ->title('No uploaded documents found in the selected applications.')
                                    ->warning()
                                    ->send();

                                return null;
                            }

                            return $response;
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
