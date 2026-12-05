<?php

namespace App\Filament\Resources\HubPosts\Schemas;

use App\Filament\RichEditor\Blocks\HubVideoBlock;
use App\Models\HubPost;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\Actions\CustomBlockAction;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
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
                                ->label('Excerpt / Brief Summary')
                                ->rows(3)
                                ->columnSpanFull()
                                ->helperText('Short overview displayed on hub cards.'),

                            RichEditor::make('content')
                                ->label('Full Content (Rich Text)')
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
                                ->visible(fn (callable $get): bool => in_array($get('type'), ['blog', 'tip_trick'], true)),

                            Select::make('extra.code_language')
                                ->label('Code Snippet Language')
                                ->options(self::CODE_LANGUAGES)
                                ->default('auto')
                                ->searchable()
                                ->helperText('Controls syntax highlighting colors and file download extension on the public page.')
                                ->visible(fn (callable $get): bool => in_array($get('type'), ['blog', 'tip_trick'], true)),

                            Textarea::make('code_snippet')
                                ->label('Code Snippet (Optional)')
                                ->rows(6)
                                ->columnSpanFull()
                                ->helperText('Displayed in a dark, syntax-highlighted code editor card with Copy and Download actions.')
                                ->visible(fn (callable $get): bool => in_array($get('type'), ['blog', 'tip_trick'], true)),

                            Textarea::make('pro_tip')
                                ->label('Pro Tip / Key Takeaway')
                                ->rows(2)
                                ->columnSpanFull()
                                ->helperText('Highlighted callout box for quick tips.')
                                ->visible(fn (callable $get): bool => $get('type') === 'tip_trick'),

                            TextInput::make('youtube_url')
                                ->label('YouTube URL')
                                ->url()
                                ->placeholder('https://www.youtube.com/watch?v=...')
                                ->maxLength(255)
                                ->helperText('Video ID will be auto-extracted upon saving.')
                                ->required(fn (callable $get): bool => $get('type') === 'video')
                                ->visible(fn (callable $get): bool => $get('type') === 'video'),

                            TextInput::make('opportunity_link')
                                ->label('Application / External Link')
                                ->url()
                                ->placeholder('https://example.com/apply')
                                ->maxLength(255)
                                ->visible(fn (callable $get): bool => $get('type') === 'opportunity'),

                            DatePicker::make('opportunity_deadline')
                                ->label('Application / Event Deadline')
                                ->native(false)
                                ->helperText('Leave empty for no deadline.')
                                ->visible(fn (callable $get): bool => $get('type') === 'opportunity'),
                        ]),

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
                        ->visible(fn (callable $get): bool => in_array($get('type'), ['blog', 'tip_trick'], true)),
                ])->columnSpan(['default' => 1, 'lg' => 2]),

                Section::make('Post Settings & Metadata')
                    ->schema([
                        TextInput::make('title')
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
                            ->maxLength(255)
                            ->unique(HubPost::class, 'slug', ignoreRecord: true)
                            ->helperText('Unique URL-friendly string.'),

                        Select::make('type')
                            ->required()
                            ->options(HubPost::TYPES)
                            ->default('blog')
                            ->live(),

                        Select::make('category')
                            ->required()
                            ->options(HubPost::categoryOptions())
                            ->searchable()
                            ->default('General')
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
