<?php

namespace App\Filament\Resources\HubPosts\Pages\Concerns;

use App\Filament\Resources\HubPosts\Tables\HubApplicationsTable;
use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use App\Services\HubApplicationDocumentService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

trait InteractsWithHubApplicationsPage
{
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;
        $user = auth()->user();

        if (! $user || ! $record instanceof HubPost) {
            return false;
        }

        if ($record->type !== 'opportunity') {
            return false;
        }

        return $user->isAdmin() || (int) $record->author_id === (int) $user->id;
    }

    public function getTitle(): string
    {
        return 'Applications: ' . $this->getOwnerRecord()->title;
    }

    public function table(Table $table): Table
    {
        return HubApplicationsTable::configure($table);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadAllZip')
                ->label('Download All Docs (ZIP)')
                ->icon('heroicon-m-archive-box-arrow-down')
                ->color('info')
                ->action(function () {
                    /** @var HubPost $post */
                    $post = $this->getOwnerRecord();
                    $apps = $post->applications()->latest()->get();
                    $response = HubApplicationDocumentService::downloadZip(
                        $apps,
                        ($post->title ?: 'Opportunity') . '_Applications',
                    );

                    if (! $response) {
                        Notification::make()
                            ->title('No uploaded candidate documents found for this listing.')
                            ->warning()
                            ->send();

                        return null;
                    }

                    return $response;
                }),

            Action::make('exportCsv')
                ->label('Export CSV')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->streamApplicationsCsv()),

            Action::make('backToPost')
                ->label('Edit Listing')
                ->icon('heroicon-m-pencil-square')
                ->url(fn (): string => static::getResource()::getUrl('edit', ['record' => $this->getOwnerRecord()])),
        ];
    }

    protected function streamApplicationsCsv(): StreamedResponse
    {
        /** @var HubPost $post */
        $post = $this->getOwnerRecord();
        $applications = $post->applications()->latest()->get();
        $fields = $post->normalizedFormFields();
        $filename = Str::slug($post->title ?: 'opportunity') . '-applications.csv';

        $sanitizeCell = static function (mixed $value): string {
            $str = is_bool($value) ? ($value ? 'Yes' : 'No') : (string) $value;
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($applications, $fields, $sanitizeCell): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");

            $headers = ['Reference Code', 'Applicant Name', 'Email', 'Phone', 'Status', 'Applied At'];
            foreach ($fields as $field) {
                $headers[] = $field['label'];
            }
            $headers[] = 'Documents Uploaded';
            fputcsv($out, $headers);

            foreach ($applications as $app) {
                $answerMap = [];
                foreach ((array) ($app->answers ?? []) as $ans) {
                    if (is_array($ans) && isset($ans['key'])) {
                        $answerMap[(string) $ans['key']] = $ans['value'] ?? '';
                    }
                }

                $docSummary = collect((array) ($app->documents ?? []))
                    ->map(fn ($d) => ($d['label'] ?? 'Doc') . ': ' . ($d['original_name'] ?? ''))
                    ->implode(' | ');

                $row = [
                    $sanitizeCell($app->reference_code),
                    $sanitizeCell($app->applicant_name),
                    $sanitizeCell($app->applicant_email),
                    $sanitizeCell($app->applicant_phone ?? ''),
                    $sanitizeCell(HubOpportunityApplication::STATUSES[$app->status] ?? $app->status),
                    $sanitizeCell($app->created_at?->toDateTimeString() ?? ''),
                ];

                foreach ($fields as $field) {
                    $row[] = $sanitizeCell($answerMap[$field['key']] ?? '');
                }

                $row[] = $sanitizeCell($docSummary);
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
