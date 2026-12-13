<?php

namespace App\Filament\Resources\HubPosts\Tables;

use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use App\Services\HubApplicationDocumentService;
use App\Services\HubApplicationStatusNotifier;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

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
                        ->modalWidth('4xl')
                        ->fillForm(function (HubOpportunityApplication $record): array {
                            $schedule = $record->formattedInterviewSchedule();
                            $rounds = [];

                            if ($schedule && ! empty($schedule['rounds'])) {
                                foreach ($schedule['rounds'] as $round) {
                                    $rounds[] = [
                                        'title' => $round['title'] ?? null,
                                        'interview_type' => $round['interview_type_key'] ?? 'standard_oral',
                                        'format' => $round['format_key'] ?? 'physical',
                                        'date' => $round['date_raw'] ?? null,
                                        'time_slot' => $round['time_slot'] ?? '09:00 AM',
                                        'timezone' => $round['timezone'] ?? 'CAT',
                                        'location' => $round['location'] ?? null,
                                        'map_url' => $round['map_url'] ?? null,
                                        'platform' => $round['platform_key'] ?? 'google_meet',
                                        'meeting_link' => $round['meeting_link'] ?? null,
                                        'contact' => $round['contact'] ?? null,
                                        'contact_details' => $round['contact_details'] ?? null,
                                        'instructions' => $round['instructions'] ?? null,
                                    ];
                                }
                            } else {
                                $rounds = [[
                                    'interview_type' => 'standard_oral',
                                    'format' => 'physical',
                                    'platform' => 'google_meet',
                                    'time_slot' => '09:00 AM',
                                    'timezone' => 'CAT',
                                ]];
                            }

                            return [
                                'status' => $record->status,
                                'notify_applicant' => true,
                                'interview_rounds_count' => $schedule['rounds_count'] ?? max(1, count($rounds)),
                                'interview_rounds' => $rounds,
                                'reviewer_notes' => $record->reviewer_notes,
                            ];
                        })
                        ->schema([
                            Select::make('status')
                                ->options(HubOpportunityApplication::STATUSES)
                                ->live()
                                ->required(),
                            Toggle::make('notify_applicant')
                                ->label('Email the applicant about this update')
                                ->helperText('Sent when the status changes, or when interview details change. Your private notes are never included.')
                                ->default(true)
                                ->dehydrated(),
                            Section::make('Interview Details')
                                ->description('Specify how many interview rounds apply and configure each round. Shown on the public Application Tracker while at the Interview stage.')
                                ->visible(fn (Get $get): bool => $get('status') === 'interview')
                                ->schema([
                                    Select::make('interview_rounds_count')
                                        ->label('Number of Interview Rounds')
                                        ->options([
                                            1 => '1 Round',
                                            2 => '2 Rounds',
                                            3 => '3 Rounds',
                                            4 => '4 Rounds',
                                            5 => '5 Rounds',
                                        ])
                                        ->default(1)
                                        ->live()
                                        ->required()
                                        ->afterStateUpdated(function (?int $state, Get $get, Set $set): void {
                                            $target = max(1, (int) ($state ?? 1));
                                            $current = is_array($get('interview_rounds')) ? $get('interview_rounds') : [];

                                            while (count($current) < $target) {
                                                $nextKey = is_int(array_key_last($current)) ? count($current) : (string) Str::uuid();
                                                $current[$nextKey] = [
                                                    'interview_type' => 'standard_oral',
                                                    'format' => 'physical',
                                                    'platform' => 'google_meet',
                                                    'time_slot' => '09:00 AM',
                                                    'timezone' => 'CAT',
                                                ];
                                            }

                                            if (count($current) > $target) {
                                                $current = array_slice($current, 0, $target, true);
                                            }

                                            $set('interview_rounds', $current);
                                        }),
                                    Repeater::make('interview_rounds')
                                        ->label('Interview Rounds & Schedule Details')
                                        ->addActionLabel('Add Another Interview Round')
                                        ->minItems(1)
                                        ->defaultItems(1)
                                        ->collapsible()
                                        ->reorderableWithButtons()
                                        ->itemLabel(function (array $state): string {
                                            $parts = [];
                                            if (filled($state['title'] ?? null)) {
                                                $parts[] = trim((string) $state['title']);
                                            }
                                            if (filled($state['interview_type'] ?? null)) {
                                                $parts[] = HubOpportunityApplication::INTERVIEW_TYPES[$state['interview_type']] ?? (string) $state['interview_type'];
                                            }
                                            if (filled($state['format'] ?? null)) {
                                                $parts[] = HubOpportunityApplication::INTERVIEW_FORMATS[$state['format']] ?? (string) $state['format'];
                                            }

                                            return $parts !== [] ? implode(' · ', $parts) : 'Interview Round';
                                        })
                                        ->columns(2)
                                        ->schema([
                                            TextInput::make('title')
                                                ->label('Round Name / Focus (Optional)')
                                                ->placeholder('e.g. Round 1 Screening, Technical Assessment, Final Panel')
                                                ->columnSpanFull(),
                                            Select::make('interview_type')
                                                ->label('Interview Type')
                                                ->options(HubOpportunityApplication::INTERVIEW_TYPES)
                                                ->default('standard_oral')
                                                ->required(),
                                            Select::make('format')
                                                ->label('Interview Format')
                                                ->options(HubOpportunityApplication::INTERVIEW_FORMATS)
                                                ->default('physical')
                                                ->live()
                                                ->required(),
                                            Group::make()
                                                ->columns(['default' => 1, 'sm' => 3])
                                                ->columnSpanFull()
                                                ->schema([
                                                    DatePicker::make('date')
                                                        ->label('Interview Date')
                                                        ->format('Y-m-d')
                                                        ->required(),
                                                    Select::make('time_slot')
                                                        ->label('Interview Time')
                                                        ->options(fn (?string $state): array => HubOpportunityApplication::interviewTimeOptions($state))
                                                        ->searchable()
                                                        ->default('09:00 AM')
                                                        ->required(),
                                                    Select::make('timezone')
                                                        ->label('Timezone')
                                                        ->options(HubOpportunityApplication::INTERVIEW_TIMEZONES)
                                                        ->searchable()
                                                        ->default('CAT')
                                                        ->required(),
                                                ]),
                                            TextInput::make('location')
                                                ->label('Location Address')
                                                ->placeholder('e.g. 42 Kabompo Road, Livingstone')
                                                ->visible(fn (Get $get): bool => ($get('format') ?? 'physical') === 'physical')
                                                ->required(fn (Get $get): bool => ($get('format') ?? 'physical') === 'physical'),
                                            TextInput::make('map_url')
                                                ->label('Google Maps Location Link (Optional)')
                                                ->url()
                                                ->placeholder('https://maps.google.com/?q=... or https://maps.app.goo.gl/...')
                                                ->visible(fn (Get $get): bool => ($get('format') ?? 'physical') === 'physical'),
                                            Select::make('platform')
                                                ->label('Select Platform')
                                                ->options(HubOpportunityApplication::ONLINE_PLATFORMS)
                                                ->default('google_meet')
                                                ->visible(fn (Get $get): bool => $get('format') === 'online')
                                                ->required(fn (Get $get): bool => $get('format') === 'online'),
                                            TextInput::make('meeting_link')
                                                ->label('Meeting Link')
                                                ->url()
                                                ->placeholder('https://meet.google.com/... or https://zoom.us/j/...')
                                                ->visible(fn (Get $get): bool => $get('format') === 'online')
                                                ->required(fn (Get $get): bool => $get('format') === 'online'),
                                            TextInput::make('contact')
                                                ->label('Interviewer / Contact Person')
                                                ->placeholder('e.g. Rabecca Banda · HR Lead'),
                                            TextInput::make('contact_details')
                                                ->label('Contact Person Details (Phone / Email)')
                                                ->placeholder('e.g. +260 977 123 456 or rabecca@company.com'),
                                            Textarea::make('instructions')
                                                ->label('Preparation & Instructions')
                                                ->placeholder('Share agenda, presentation topic, practical brief, or test instructions...')
                                                ->rows(2)
                                                ->columnSpanFull(),
                                        ]),
                                ]),
                            Textarea::make('reviewer_notes')
                                ->label('Private Reviewer Notes')
                                ->rows(3),
                        ])
                        ->action(function (HubOpportunityApplication $record, array $data): void {
                            $previousStatus = (string) $record->status;
                            $previousInterview = is_array($record->interview_details) ? $record->interview_details : null;
                            $interviewDetails = $record->interview_details;

                            if (($data['status'] ?? null) === 'interview') {
                                $cleanRounds = [];
                                $rawRounds = is_array($data['interview_rounds'] ?? null) ? $data['interview_rounds'] : [];

                                foreach (array_values($rawRounds) as $idx => $roundRaw) {
                                    if (! is_array($roundRaw)) {
                                        continue;
                                    }

                                    $format = ($roundRaw['format'] ?? 'physical') === 'online' ? 'online' : 'physical';
                                    $timeSlot = filled($roundRaw['time_slot'] ?? null) ? trim((string) $roundRaw['time_slot']) : null;
                                    $timezone = filled($roundRaw['timezone'] ?? null) ? trim((string) $roundRaw['timezone']) : null;
                                    $combinedTime = ($timeSlot !== null || $timezone !== null)
                                        ? trim(implode(', ', array_filter([$timeSlot, $timezone])))
                                        : (filled($roundRaw['time'] ?? null) ? trim((string) $roundRaw['time']) : null);

                                    $cleanedRound = array_filter([
                                        'round_number' => $idx + 1,
                                        'title' => filled($roundRaw['title'] ?? null) ? trim((string) $roundRaw['title']) : null,
                                        'interview_type' => filled($roundRaw['interview_type'] ?? null) ? (string) $roundRaw['interview_type'] : null,
                                        'format' => $format,
                                        'date' => filled($roundRaw['date'] ?? null) ? (string) $roundRaw['date'] : null,
                                        'time_slot' => $timeSlot,
                                        'timezone' => $timezone,
                                        'time' => $combinedTime,
                                        'location' => ($format === 'physical' && filled($roundRaw['location'] ?? null)) ? trim((string) $roundRaw['location']) : null,
                                        'map_url' => ($format === 'physical' && filled($roundRaw['map_url'] ?? null)) ? trim((string) $roundRaw['map_url']) : null,
                                        'platform' => ($format === 'online' && filled($roundRaw['platform'] ?? null)) ? (string) $roundRaw['platform'] : null,
                                        'meeting_link' => ($format === 'online' && filled($roundRaw['meeting_link'] ?? null)) ? trim((string) $roundRaw['meeting_link']) : null,
                                        'contact' => filled($roundRaw['contact'] ?? null) ? trim((string) $roundRaw['contact']) : null,
                                        'contact_details' => filled($roundRaw['contact_details'] ?? null) ? trim((string) $roundRaw['contact_details']) : null,
                                        'instructions' => filled($roundRaw['instructions'] ?? null) ? trim((string) $roundRaw['instructions']) : null,
                                    ], fn ($value): bool => $value !== null && $value !== '');

                                    if ($cleanedRound !== []) {
                                        $cleanRounds[] = $cleanedRound;
                                    }
                                }

                                $interviewDetails = $cleanRounds !== []
                                    ? [
                                        'rounds_count' => max((int) ($data['interview_rounds_count'] ?? 0), count($cleanRounds)),
                                        'rounds' => $cleanRounds,
                                    ]
                                    : null;
                            }

                            $record->update([
                                'status' => (string) $data['status'],
                                'interview_details' => $interviewDetails,
                                'reviewer_notes' => $data['reviewer_notes'] ?? null,
                                'reviewed_at' => now(),
                            ]);

                            $wouldNotify = HubApplicationStatusNotifier::shouldNotify($record, $previousStatus, $previousInterview);
                            $emailed = (bool) ($data['notify_applicant'] ?? true)
                                && HubApplicationStatusNotifier::notify($record, $previousStatus, $previousInterview);

                            Notification::make()
                                ->title(match (true) {
                                    $emailed => 'Status updated · applicant emailed',
                                    $wouldNotify && (bool) ($data['notify_applicant'] ?? true) => 'Status updated · email could not be sent',
                                    $wouldNotify => 'Status updated · email not sent',
                                    default => 'Application status updated.',
                                })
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
