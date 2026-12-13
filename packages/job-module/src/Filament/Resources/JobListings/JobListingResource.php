<?php

namespace Thinker\JobModule\Filament\Resources\JobListings;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Thinker\JobModule\Actions\ApproveListing;
use Thinker\JobModule\Actions\UnpublishListing;
use Thinker\JobModule\Data\DocumentRequest;
use Thinker\JobModule\Data\FormField;
use Thinker\JobModule\Enums\ApplicationMode;
use Thinker\JobModule\Enums\ListingStatus;
use Thinker\JobModule\Enums\WorkMode;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Filament\JobModulePlugin;
use Thinker\JobModule\Filament\Resources\JobApplications\JobApplicationResource;
use Thinker\JobModule\Models\JobListing;
use UnitEnum;

class JobListingResource extends Resource
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $navigationLabel = 'Job listings';

    protected static ?string $modelLabel = 'job listing';

    protected static ?int $navigationSort = 1;

    public static function getModel(): string
    {
        return config('job-module.models.listing');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return JobModulePlugin::get()?->getNavigationGroup() ?? 'Jobs';
    }

    protected static function isAdmin(): bool
    {
        return JobModule::isAdmin(auth()->user());
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->withCount('applications');

        return static::isAdmin() ? $query : $query->ownedBy(auth()->user());
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::isAdmin()) {
            return null;
        }

        $count = static::getModel()::query()->pendingReview()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Awaiting approval';
    }

    public static function form(Schema $schema): Schema
    {
        $options = fn (string $enum) => collect($enum::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();

        return $schema->components([
            Section::make('Listing')->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                TextInput::make('organization')->maxLength(255),
                Select::make('opportunity_type')->options((array) config('job-module.opportunity_types'))->default('job')->required(),
                Select::make('work_mode')->options($options(WorkMode::class)),
                TextInput::make('location')->maxLength(255),
                TextInput::make('compensation')->maxLength(255),
                DatePicker::make('deadline')->helperText('Applications are accepted until the end of this day.'),
                TextInput::make('slug')->maxLength(180)->helperText('Leave blank to build it from the title. Saved URL-safe.')
                    ->dehydrateStateUsing(fn (?string $state) => filled($state) ? Str::slug($state) : null),
                Textarea::make('summary')->maxLength(500)->rows(2)->columnSpanFull(),
                RichEditor::make('description')->columnSpanFull(),
            ]),

            Section::make('How people apply')->columns(2)->schema([
                Select::make('application_mode')->options($options(ApplicationMode::class))
                    ->default(ApplicationMode::PlatformForm->value)->required()->live()->columnSpanFull(),
                TextInput::make('notification_email')->email()->maxLength(190)
                    ->helperText('New-application alerts go here. Defaults to your account email.')
                    ->visible(fn (Get $get) => $get('application_mode') === ApplicationMode::PlatformForm->value),
                TextInput::make('application_email')->email()->maxLength(190)->required()
                    ->visible(fn (Get $get) => $get('application_mode') === ApplicationMode::Email->value),
                TextInput::make('application_email_subject')->maxLength(255)->placeholder('Application: {title}')
                    ->visible(fn (Get $get) => $get('application_mode') === ApplicationMode::Email->value),
                TagsInput::make('required_documents_checklist')->label('Documents to attach')->columnSpanFull()
                    ->visible(fn (Get $get) => $get('application_mode') === ApplicationMode::Email->value),
                TextInput::make('external_url')->url()->maxLength(500)->required()->columnSpanFull()
                    ->visible(fn (Get $get) => $get('application_mode') === ApplicationMode::ExternalLink->value),
                Textarea::make('application_instructions')->rows(3)->maxLength(5000)->columnSpanFull()
                    ->visible(fn (Get $get) => $get('application_mode') !== ApplicationMode::PlatformForm->value),
            ]),

            Section::make('Application form')
                ->description('Questions and documents applicants fill in on the platform.')
                ->visible(fn (Get $get) => $get('application_mode') === ApplicationMode::PlatformForm->value)
                ->schema([
                    Repeater::make('form_fields')->label('Questions')->columns(2)->collapsible()->defaultItems(0)
                        ->maxItems(\Thinker\JobModule\Support\Rules::MAX_FORM_FIELDS)
                        ->itemLabel(fn (array $state) => $state['label'] ?? null)
                        ->schema([
                            TextInput::make('label')->required()->maxLength(255),
                            Select::make('type')->options(array_combine(FormField::TYPES, array_map('ucfirst', FormField::TYPES)))->default('text')->required()->live(),
                            TextInput::make('options')->helperText('Comma-separated')->visible(fn (Get $get) => $get('type') === 'select'),
                            TextInput::make('placeholder')->maxLength(255),
                            Toggle::make('required'),
                        ]),
                    Repeater::make('document_requests')->label('Documents')->columns(2)->collapsible()->defaultItems(0)
                        ->maxItems(\Thinker\JobModule\Support\Rules::MAX_DOCUMENT_REQUESTS)
                        ->itemLabel(fn (array $state) => $state['label'] ?? null)
                        ->schema([
                            TextInput::make('label')->required()->maxLength(255)->placeholder('CV'),
                            Select::make('accepted_types')->options(collect(DocumentRequest::TYPE_RULES)->map(fn ($r) => $r['label'])->all())->default('pdf_doc')->required(),
                            TextInput::make('max_size_mb')->numeric()->minValue(1)->maxValue((int) config('job-module.documents.max_size_mb', 20))->default(5)->suffix('MB'),
                            Toggle::make('required')->default(true),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->limit(50)->description(fn (JobListing $r) => $r->organization),
                TextColumn::make('opportunity_type')->label('Type')->formatStateUsing(fn ($state, JobListing $r) => $r->opportunityTypeLabel())->toggleable(),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state, JobListing $r) => $r->displayStatus()->label())
                    ->color(fn ($state, JobListing $r) => match ($r->displayStatus()) {
                        ListingStatus::Published => 'success',
                        ListingStatus::PendingReview => 'warning',
                        ListingStatus::Unpublished, ListingStatus::Closed => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('applications_count')->label('Applications')->sortable(),
                TextColumn::make('deadline')->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(ListingStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('approve')->label('Approve & publish')->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (JobListing $r) => static::isAdmin() && $r->status !== ListingStatus::Published)
                    ->requiresConfirmation()
                    ->action(function (JobListing $r): void {
                        app(ApproveListing::class)->handle($r, auth()->user());
                        Notification::make()->title('Published · owner notified')->success()->send();
                    }),
                Action::make('unpublish')->icon(Heroicon::OutlinedEyeSlash)->color('gray')
                    ->visible(fn (JobListing $r) => static::isAdmin() && $r->status === ListingStatus::Published)
                    ->requiresConfirmation()
                    ->action(function (JobListing $r): void {
                        app(UnpublishListing::class)->handle($r, auth()->user());
                        Notification::make()->title('Unpublished · owner notified')->success()->send();
                    }),
                Action::make('applications')->icon(Heroicon::OutlinedInbox)
                    ->url(fn (JobListing $r) => JobApplicationResource::getUrl('index', ['filters' => ['listing' => ['value' => $r->getKey()]]])),
                Action::make('csv')->label('Export CSV')->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (JobListing $r) => $r->applications_count > 0)
                    ->url(fn (JobListing $r) => route('job-module.web.applications.csv', $r->getKey())),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobListings::route('/'),
            'create' => Pages\CreateJobListing::route('/create'),
            'edit' => Pages\EditJobListing::route('/{record}/edit'),
        ];
    }
}
