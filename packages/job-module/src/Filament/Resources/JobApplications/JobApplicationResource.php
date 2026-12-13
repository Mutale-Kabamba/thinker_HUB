<?php

namespace Thinker\JobModule\Filament\Resources\JobApplications;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Thinker\JobModule\Actions\ChangeApplicationStatus;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Enums\InterviewFormat;
use Thinker\JobModule\Enums\InterviewType;
use Thinker\JobModule\Enums\MeetingPlatform;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Filament\JobModulePlugin;
use Thinker\JobModule\Models\InterviewRound;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Support\Rules;
use UnitEnum;

/** The applicant inbox. Employers see applications to their own listings; admins see all. */
class JobApplicationResource extends Resource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $navigationLabel = 'Applications';

    protected static ?string $modelLabel = 'application';

    protected static ?int $navigationSort = 2;

    public static function getModel(): string
    {
        return config('job-module.models.application');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return JobModulePlugin::get()?->getNavigationGroup() ?? 'Jobs';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    protected static function isAdmin(): bool
    {
        return JobModule::isAdmin(auth()->user());
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('listing');

        return static::isAdmin()
            ? $query
            : $query->whereHas('listing', fn ($q) => $q->ownedBy(auth()->user()));
    }

    /** @return array<string, string> */
    protected static function enumOptions(string $enum): array
    {
        return collect($enum::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('reference_code')->label('Reference')->searchable()->copyable(),
                TextColumn::make('applicant_name')->label('Applicant')->searchable()->description(fn (JobApplication $r) => $r->applicant_email),
                TextColumn::make('listing.title')->label('Listing')->limit(40),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (ApplicationStatus $state) => $state->label())
                    ->color(fn (ApplicationStatus $state) => match ($state) {
                        ApplicationStatus::Accepted => 'success',
                        ApplicationStatus::Rejected => 'danger',
                        ApplicationStatus::Interview, ApplicationStatus::Shortlisted => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Applied')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('listing')->label('Listing')
                    ->options(fn () => (static::isAdmin()
                        ? JobModule::model('listing')::query()
                        : JobModule::model('listing')::query()->ownedBy(auth()->user()))
                        ->latest('id')->limit(500)->pluck('title', 'id')->all())
                    ->query(fn (Builder $q, array $data) => filled($data['value'] ?? null) ? $q->where('job_listing_id', $data['value']) : $q),
                SelectFilter::make('status')->options(ApplicationStatus::options()),
            ])
            ->recordActions([
                Action::make('inspect')->label('View')->icon(Heroicon::OutlinedEye)
                    ->modalHeading(fn (JobApplication $r) => $r->applicant_name.' · '.$r->reference_code)
                    ->modalSubmitAction(false)
                    ->modalContent(fn (JobApplication $r) => view('job-module::filament.application-details', [
                        'application' => $r->load(['documents', 'interviewRounds']),
                    ])),
                Action::make('update_status')->label('Update status')->icon(Heroicon::OutlinedArrowPath)
                    ->fillForm(fn (JobApplication $r) => [
                        'status' => $r->status->value,
                        'reviewer_notes' => $r->reviewer_notes,
                        'notify_applicant' => true,
                        'interview_rounds' => $r->interviewRounds->map(fn (InterviewRound $round) => $round->signatureData())->all(),
                    ])
                    ->schema([
                        Select::make('status')->options(ApplicationStatus::options())->required()->live(),
                        Toggle::make('notify_applicant')->label('Email the applicant')->default(true)
                            ->helperText('Private notes are never sent.'),
                        Textarea::make('reviewer_notes')->label('Private notes')->rows(3)->maxLength(5000),
                        Repeater::make('interview_rounds')->label('Interview rounds')
                            ->visible(fn (Get $get) => $get('status') === ApplicationStatus::Interview->value)
                            ->minItems(1)->maxItems(Rules::MAX_INTERVIEW_ROUNDS)->defaultItems(1)->columns(3)->collapsible()
                            ->schema([
                                TextInput::make('title')->maxLength(255),
                                Select::make('interview_type')->options(static::enumOptions(InterviewType::class)),
                                Select::make('format')->options(static::enumOptions(InterviewFormat::class))->live(),
                                DatePicker::make('date')->required(),
                                Select::make('time_slot')->options(Rules::interviewTimeSlots())->searchable(),
                                Select::make('timezone')->options(array_combine(array_keys((array) config('job-module.timezones')), array_keys((array) config('job-module.timezones'))))
                                    ->default(config('job-module.default_timezone', 'CAT')),
                                TextInput::make('location')->maxLength(255)
                                    ->visible(fn (Get $get) => $get('format') !== InterviewFormat::Online->value),
                                TextInput::make('map_url')->url()->maxLength(500)
                                    ->visible(fn (Get $get) => $get('format') !== InterviewFormat::Online->value),
                                Select::make('platform')->options(static::enumOptions(MeetingPlatform::class))
                                    ->visible(fn (Get $get) => $get('format') === InterviewFormat::Online->value),
                                TextInput::make('meeting_link')->url()->maxLength(500)
                                    ->visible(fn (Get $get) => $get('format') === InterviewFormat::Online->value),
                                TextInput::make('contact')->maxLength(255),
                                TextInput::make('contact_details')->maxLength(255),
                                Textarea::make('instructions')->maxLength(2000)->columnSpanFull(),
                            ]),
                    ])
                    ->action(function (JobApplication $record, array $data): void {
                        $options = [
                            'reviewer_notes' => $data['reviewer_notes'] ?? null,
                            'notify_applicant' => (bool) ($data['notify_applicant'] ?? true),
                        ];
                        if (($data['status'] ?? null) === ApplicationStatus::Interview->value) {
                            $options['interview_rounds'] = array_values($data['interview_rounds'] ?? []);
                        }

                        $result = app(ChangeApplicationStatus::class)->handle($record, $data['status'], auth()->user(), $options);

                        Notification::make()
                            ->title($result['notified'] ? 'Status updated · applicant emailed' : 'Status updated · email not sent')
                            ->success()
                            ->send();
                    }),
                Action::make('download_zip')->label('Documents (ZIP)')->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (JobApplication $r) => route('job-module.web.applications.documents.zip', $r->getKey())),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobApplications::route('/'),
        ];
    }
}
