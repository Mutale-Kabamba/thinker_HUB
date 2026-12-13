<?php

namespace App\Filament\Resources\HubPosts\Schemas;

use App\Filament\RichEditor\Blocks\HubVideoBlock;
use App\Models\HubPost;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\Actions\CustomBlockAction;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class HubPostForm
{
    public const CODE_LANGUAGES = [
        'auto' => 'Auto Detect',
        'python' => 'Python',
        'javascript' => 'JavaScript',
        'typescript' => 'TypeScript',
        'php' => 'PHP',
        'html' => 'HTML',
        'css' => 'CSS',
        'sql' => 'SQL',
        'bash' => 'Bash / Shell',
        'json' => 'JSON',
        'java' => 'Java',
        'cpp' => 'C++',
        'csharp' => 'C#',
        'go' => 'Go',
        'rust' => 'Rust',
        'dart' => 'Dart / Flutter',
        'yaml' => 'YAML',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Content & Details')
                        ->schema([
                            Textarea::make('excerpt')
                                ->label(fn (Get $get): string => $get('type') === 'opportunity' ? 'Opportunity Summary' : 'Excerpt / Brief Summary')
                                ->rows(3)
                                ->columnSpanFull()
                                ->helperText('Short overview displayed on public cards and search results.'),

                            RichEditor::make('content')
                                ->label(fn (Get $get): string => $get('type') === 'opportunity' ? 'Role Description, Eligibility & Details (Rich Text)' : 'Full Content (Rich Text)')
                                ->columnSpanFull()
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsDirectory('hub-attachments')
                                ->customBlocks([
                                    HubVideoBlock::class,
                                ])
                                ->tools([
                                    RichEditorTool::make('insertVideo')
                                        ->label('Insert Video (YouTube or 20MB Upload)')
                                        ->icon(Heroicon::OutlinedVideoCamera)
                                        ->action(CustomBlockAction::NAME, "{ id: 'hub-video', mode: 'insert' }"),
                                ])
                                ->toolbarButtons([
                                    ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                                    ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
                                    ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                                    ['blockquote', 'codeBlock', 'bulletList', 'orderedList', 'table'],
                                    ['attachFiles', 'insertVideo'],
                                    ['undo', 'redo'],
                                ])
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['blog', 'tip_trick', 'opportunity'], true)),

                            Select::make('extra.code_language')
                                ->label('Code Snippet Language')
                                ->options(self::CODE_LANGUAGES)
                                ->default('auto')
                                ->searchable()
                                ->helperText('Controls syntax highlighting colors and file download extension on the public page.')
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['blog', 'tip_trick'], true)),

                            Textarea::make('code_snippet')
                                ->label('Code Snippet (Optional)')
                                ->rows(6)
                                ->columnSpanFull()
                                ->helperText('Displayed in a dark, syntax-highlighted code editor card with Copy and Download actions.')
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['blog', 'tip_trick'], true)),

                            Textarea::make('pro_tip')
                                ->label('Pro Tip / Key Takeaway')
                                ->rows(2)
                                ->columnSpanFull()
                                ->helperText('Highlighted callout box for quick tips.')
                                ->visible(fn (Get $get): bool => $get('type') === 'tip_trick'),

                            TextInput::make('youtube_url')
                                ->label('YouTube URL')
                                ->url()
                                ->placeholder('https://www.youtube.com/watch?v=...')
                                ->maxLength(255)
                                ->helperText('Video ID will be auto-extracted upon saving.')
                                ->required(fn (Get $get): bool => $get('type') === 'video')
                                ->visible(fn (Get $get): bool => $get('type') === 'video'),
                        ]),

                    Section::make('Opportunity Details')
                        ->description('Highlight key role, fellowship, or scholarship facts at the top of the listing.')
                        ->icon(Heroicon::OutlinedBriefcase)
                        ->columns(['default' => 1, 'sm' => 2])
                        ->schema([
                            Select::make('extra.opportunity_type')
                                ->label('Opportunity Type')
                                ->options(HubPost::OPPORTUNITY_SUBTYPES)
                                ->default('Job')
                                ->required(fn (Get $get): bool => $get('type') === 'opportunity'),

                            TextInput::make('extra.provider')
                                ->label('Employer / Host Organization')
                                ->default(fn (): string => (string) (auth()->user()?->company ?: auth()->user()?->name ?: ''))
                                ->placeholder('e.g. Acme Tech Zambia or Thinker Foundation')
                                ->maxLength(160)
                                ->required(fn (Get $get): bool => $get('type') === 'opportunity'),

                            Select::make('extra.work_mode')
                                ->label('Work / Study Mode')
                                ->options(HubPost::WORK_MODES)
                                ->default('On-site'),

                            TextInput::make('extra.location')
                                ->label('Location / City')
                                ->placeholder('e.g. Lusaka, Zambia or Worldwide')
                                ->maxLength(160),

                            TextInput::make('extra.compensation')
                                ->label('Compensation / Stipend / Award')
                                ->placeholder('e.g. K15,000/mo, Full Tuition, Competitive')
                                ->maxLength(160),

                            DatePicker::make('opportunity_deadline')
                                ->label('Application / Closing Deadline')
                                ->native(false)
                                ->helperText('Leave empty for rolling or open-ended applications.'),
                        ])
                        ->visible(fn (Get $get): bool => $get('type') === 'opportunity'),

                    Section::make('Application Intake & Custom Form')
                        ->description('Choose whether applicants apply via an in-platform custom form, email instructions, or an external careers link.')
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->headerActions([
                            Action::make('applyJobPreset')
                                ->label('Job Form Preset')
                                ->icon(Heroicon::OutlinedSparkles)
                                ->color('gray')
                                ->visible(fn (Get $get): bool => ($get('extra.application_mode') ?? 'platform_form') === 'platform_form')
                                ->action(function (Set $set): void {
                                    $set('extra.application_mode', 'platform_form');
                                    $set('extra.form_fields', [
                                        ['label' => 'Current Role / Title', 'type' => 'text', 'placeholder' => 'e.g. Software Developer', 'required' => true],
                                        ['label' => 'Years of Experience', 'type' => 'number', 'placeholder' => 'e.g. 2', 'required' => true],
                                        ['label' => 'LinkedIn or Portfolio URL', 'type' => 'url', 'placeholder' => 'https://...', 'required' => false],
                                        ['label' => 'Why are you a strong fit for this role?', 'type' => 'textarea', 'placeholder' => 'Share a concise summary of your experience...', 'required' => true],
                                    ]);
                                    $set('extra.document_requests', [
                                        ['label' => 'CV / Resume', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => true],
                                        ['label' => 'Cover Letter', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => false],
                                    ]);
                                }),

                            Action::make('applyScholarshipPreset')
                                ->label('Scholarship Preset')
                                ->icon(Heroicon::OutlinedAcademicCap)
                                ->color('gray')
                                ->visible(fn (Get $get): bool => ($get('extra.application_mode') ?? 'platform_form') === 'platform_form')
                                ->action(function (Set $set): void {
                                    $set('extra.application_mode', 'platform_form');
                                    $set('extra.form_fields', [
                                        ['label' => 'Institution / University', 'type' => 'text', 'placeholder' => 'Current or most recent school', 'required' => true],
                                        ['label' => 'Field of Study', 'type' => 'text', 'placeholder' => 'e.g. Computer Science', 'required' => true],
                                        ['label' => 'Statement of Purpose', 'type' => 'textarea', 'placeholder' => 'Outline your goals and motivation...', 'required' => true],
                                    ]);
                                    $set('extra.document_requests', [
                                        ['label' => 'Academic Transcript', 'accepted_types' => 'pdf', 'max_size_mb' => 10, 'required' => true],
                                        ['label' => 'CV / Resume', 'accepted_types' => 'pdf_doc', 'max_size_mb' => 5, 'required' => true],
                                    ]);
                                }),
                        ])
                        ->schema([
                            Select::make('extra.application_mode')
                                ->label('How Should Candidates Apply?')
                                ->options(HubPost::APPLICATION_MODES)
                                ->default('platform_form')
                                ->live()
                                ->required(fn (Get $get): bool => $get('type') === 'opportunity'),

                            // Mode A: Email Submission
                            TextInput::make('extra.application_email')
                                ->label('Receiving Application Email')
                                ->email()
                                ->default(fn (): string => (string) (auth()->user()?->email ?: ''))
                                ->placeholder('careers@company.com')
                                ->required(fn (Get $get): bool => $get('type') === 'opportunity' && $get('extra.application_mode') === 'email')
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && $get('extra.application_mode') === 'email'),

                            TextInput::make('extra.application_email_subject')
                                ->label('Suggested Email Subject (Optional)')
                                ->placeholder('e.g. Application: Backend Engineer — [Your Full Name]')
                                ->maxLength(180)
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && $get('extra.application_mode') === 'email'),

                            TagsInput::make('extra.required_documents_checklist')
                                ->label('Documents Applicants Should Attach in Email')
                                ->placeholder('Type document name (e.g. CV, Cover Letter) & press Enter')
                                ->helperText('Shown as a clear checklist above the email apply button.')
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && $get('extra.application_mode') === 'email'),

                            // Mode B: External Link
                            TextInput::make('opportunity_link')
                                ->label('External Application / Careers URL')
                                ->url()
                                ->placeholder('https://example.com/careers/apply')
                                ->maxLength(255)
                                ->required(fn (Get $get): bool => $get('type') === 'opportunity' && $get('extra.application_mode') === 'external_link')
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && $get('extra.application_mode') === 'external_link'),

                            Textarea::make('extra.application_instructions')
                                ->label('Application Instructions (Optional)')
                                ->rows(3)
                                ->placeholder('Add submission notes, reference formatting, or instructions for applicants...')
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && in_array($get('extra.application_mode'), ['email', 'external_link'], true)),

                            // Mode C: Customizable In-Platform Form
                            TextInput::make('extra.notification_email')
                                ->label('Employer Notification Email (Optional)')
                                ->email()
                                ->default(fn (): string => (string) (auth()->user()?->email ?: ''))
                                ->placeholder('hr@company.com')
                                ->helperText('Receives instant email alerts when candidates apply here (defaults to your account email). Applicants automatically receive a confirmation email too.')
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && ($get('extra.application_mode') ?? 'platform_form') === 'platform_form'),

                            Repeater::make('extra.form_fields')
                                ->label('Custom Questions & Info to Capture')
                                ->helperText('Full Name, Email, and Phone are captured automatically. Add any extra questions below.')
                                ->addActionLabel('Add Question / Field')
                                ->collapsible()
                                ->reorderable()
                                ->defaultItems(0)
                                ->itemLabel(fn (array $state): string => trim((string) ($state['label'] ?? '')) !== ''
                                    ? ($state['label'] . (! empty($state['required']) ? ' *' : ''))
                                    : 'New Question')
                                ->columns(['default' => 1, 'sm' => 2])
                                ->schema([
                                    TextInput::make('label')
                                        ->label('Question / Field Label')
                                        ->placeholder('e.g. LinkedIn Profile or Why do you want this role?')
                                        ->maxLength(160)
                                        ->required(),

                                    Select::make('type')
                                        ->label('Input Type')
                                        ->options([
                                            'text' => 'Short Text',
                                            'textarea' => 'Paragraph / Motivation',
                                            'phone' => 'Phone Number',
                                            'email' => 'Email Address',
                                            'url' => 'URL (Portfolio / LinkedIn / GitHub)',
                                            'number' => 'Number (e.g. Years of Experience)',
                                            'select' => 'Dropdown Choice',
                                            'checkbox' => 'Yes / No Confirmation',
                                        ])
                                        ->default('text')
                                        ->live()
                                        ->required(),

                                    TextInput::make('options')
                                        ->label('Dropdown Choices (comma-separated)')
                                        ->placeholder('Junior, Mid-Level, Senior')
                                        ->columnSpanFull()
                                        ->visible(fn (Get $get): bool => $get('type') === 'select')
                                        ->required(fn (Get $get): bool => $get('type') === 'select'),

                                    TextInput::make('placeholder')
                                        ->label('Hint / Placeholder (Optional)')
                                        ->placeholder('Brief guidance shown inside the input')
                                        ->maxLength(160),

                                    Toggle::make('required')
                                        ->label('Required Field')
                                        ->default(true)
                                        ->inline(false),
                                ])
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && ($get('extra.application_mode') ?? 'platform_form') === 'platform_form'),

                            Repeater::make('extra.document_requests')
                                ->label('Requested Document Uploads')
                                ->helperText('Specify each document candidates should upload (e.g. CV, Cover Letter, Academic Transcript). Stored privately for your review.')
                                ->addActionLabel('Add Document Slot')
                                ->collapsible()
                                ->reorderable()
                                ->defaultItems(0)
                                ->itemLabel(fn (array $state): string => trim((string) ($state['label'] ?? '')) !== ''
                                    ? ($state['label'] . (! empty($state['required']) ? ' *' : ''))
                                    : 'Document Slot')
                                ->columns(['default' => 1, 'sm' => 2])
                                ->schema([
                                    TextInput::make('label')
                                        ->label('Document Name')
                                        ->placeholder('e.g. CV / Resume or Academic Transcript')
                                        ->maxLength(120)
                                        ->required(),

                                    Select::make('accepted_types')
                                        ->label('Allowed File Format')
                                        ->options([
                                            'pdf' => 'PDF Only (.pdf)',
                                            'pdf_doc' => 'PDF or Word (.pdf, .doc, .docx)',
                                            'image' => 'Image (.png, .jpg, .webp)',
                                            'any_archive' => 'PDF, Docs, Image, or ZIP',
                                        ])
                                        ->default('pdf_doc')
                                        ->required(),

                                    Select::make('max_size_mb')
                                        ->label('Max File Size')
                                        ->options([
                                            2 => '2 MB',
                                            5 => '5 MB',
                                            10 => '10 MB',
                                            20 => '20 MB',
                                        ])
                                        ->default(5)
                                        ->required(),

                                    Toggle::make('required')
                                        ->label('Required Document')
                                        ->default(true)
                                        ->inline(false),
                                ])
                                ->visible(fn (Get $get): bool => $get('type') === 'opportunity' && ($get('extra.application_mode') ?? 'platform_form') === 'platform_form'),
                        ])
                        ->visible(fn (Get $get): bool => $get('type') === 'opportunity'),

                    Section::make('Featured Quote')
                        ->description('Always displayed as a styled quote block at the bottom of the blog/article on the public site.')
                        ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                        ->schema([
                            Textarea::make('extra.quote_text')
                                ->label('Quote')
                                ->rows(3)
                                ->placeholder('Enter a key takeaway, insight, or memorable quote to close this article...')
                                ->columnSpanFull(),

                            TextInput::make('extra.quote_author')
                                ->label('Quote Author / Attribution (Optional)')
                                ->placeholder('e.g. Ada Lovelace or think.er HUB Editorial')
                                ->maxLength(160)
                                ->columnSpanFull(),
                        ])
                        ->visible(fn (Get $get): bool => in_array($get('type'), ['blog', 'tip_trick'], true)),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                Section::make('Post Settings & Metadata')
                    ->schema([
                        TextInput::make('title')
                            ->label(fn (Get $get): string => $get('type') === 'opportunity' ? 'Opportunity Title / Role Name' : 'Title')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, callable $set) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->required()
                            ->maxLength(180)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug((string) $state)))
                            ->dehydrateStateUsing(fn ($state): string => Str::slug((string) $state))
                            ->unique(HubPost::class, 'slug', ignoreRecord: true)
                            ->helperText('Short web address, e.g. "laravel-deployment-tips". Spaces and punctuation are converted automatically.'),

                        Select::make('type')
                            ->required()
                            ->options(HubPost::TYPES)
                            ->default(function (): string {
                                $user = auth()->user();
                                if ($user?->isEmployer()) {
                                    return 'opportunity';
                                }
                                if ($user?->isResearcher()) {
                                    return 'tip_trick';
                                }

                                return 'blog';
                            })
                            ->disabled(fn (): bool => auth()->user()?->isEmployer() ?? false)
                            ->dehydrated()
                            ->helperText(fn (): ?string => (auth()->user()?->isEmployer() ?? false)
                                ? 'Employer accounts publish Opportunity listings.'
                                : null)
                            ->live(),

                        Select::make('category')
                            ->required()
                            ->options(HubPost::categoryOptions())
                            ->searchable()
                            ->default(fn (): string => (auth()->user()?->isEmployer() ?? false) ? 'Career' : 'General')
                            ->createOptionForm([
                                TextInput::make('category')
                                    ->required()
                                    ->maxLength(255),
                            ]),

                        Toggle::make('is_published')
                            ->label('Published (visible on public Hub)')
                            ->default(fn () => auth()->user()?->isAdmin() ?? false)
                            ->disabled(fn () => ! (auth()->user()?->isAdmin() ?? false))
                            ->helperText(fn () => ! (auth()->user()?->isAdmin() ?? false)
                                ? 'New submissions and edits to published posts require Admin review and approval before going public.'
                                : 'Publish immediately to the public Knowledge Hub.'),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 1]),
            ]);
    }
}
