<?php

namespace App\Filament\Contributor\Resources\ReceivedApplicationResource\Pages;

use App\Filament\Contributor\Resources\HubPostResource;
use App\Filament\Contributor\Resources\ReceivedApplicationResource;
use App\Models\HubOpportunityApplication;
use App\Services\HubApplicationDocumentService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListReceivedApplications extends ListRecords
{
    protected static string $resource = ReceivedApplicationResource::class;

    public function getTitle(): string
    {
        return 'Received Applications';
    }

    public function getSubheading(): ?string
    {
        return 'Review candidate responses, download uploaded documents, and update application statuses across all your opportunities.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadAllZip')
                ->label('Download All Docs (ZIP)')
                ->icon('heroicon-m-archive-box-arrow-down')
                ->color('info')
                ->action(function () {
                    $apps = ReceivedApplicationResource::getEloquentQuery()->latest()->get();
                    $response = HubApplicationDocumentService::downloadZip($apps, 'Received_Applications_Documents');

                    if (! $response) {
                        Notification::make()
                            ->title('No uploaded candidate documents found.')
                            ->warning()
                            ->send();

                        return null;
                    }

                    return $response;
                }),

            Action::make('exportAllCsv')
                ->label('Export CSV')
                ->icon('heroicon-m-arrow-down-tray')
                ->color('gray')
                ->action(fn (): StreamedResponse => $this->streamCsv()),

            Action::make('manageOpportunities')
                ->label('My Job Opportunities')
                ->icon('heroicon-m-briefcase')
                ->url(fn (): string => HubPostResource::getUrl('index')),
        ];
    }

    protected function streamCsv(): StreamedResponse
    {
        $applications = ReceivedApplicationResource::getEloquentQuery()->latest()->get();

        $sanitizeCell = static function (mixed $value): string {
            $str = is_bool($value) ? ($value ? 'Yes' : 'No') : (string) $value;
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }

            return $str;
        };

        return response()->streamDownload(function () use ($applications, $sanitizeCell): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Reference Code',
                'Opportunity',
                'Applicant Name',
                'Email',
                'Phone',
                'Status',
                'Applied At',
                'Responses',
                'Documents',
            ]);

            foreach ($applications as $app) {
                $answersSummary = collect((array) ($app->answers ?? []))
                    ->map(function ($ans): string {
                        $label = (string) ($ans['label'] ?? '');
                        $val = $ans['value'] ?? '';
                        $valText = is_bool($val) ? ($val ? 'Yes' : 'No') : (string) $val;

                        return "{$label}: {$valText}";
                    })
                    ->implode(' | ');

                $docSummary = collect((array) ($app->documents ?? []))
                    ->map(fn ($d): string => ($d['label'] ?? 'Doc') . ': ' . ($d['original_name'] ?? ''))
                    ->implode(' | ');

                fputcsv($out, [
                    $sanitizeCell($app->reference_code),
                    $sanitizeCell($app->post?->title ?? ''),
                    $sanitizeCell($app->applicant_name),
                    $sanitizeCell($app->applicant_email),
                    $sanitizeCell($app->applicant_phone ?? ''),
                    $sanitizeCell(HubOpportunityApplication::STATUSES[$app->status] ?? $app->status),
                    $sanitizeCell($app->created_at?->toDateTimeString() ?? ''),
                    $sanitizeCell($answersSummary),
                    $sanitizeCell($docSummary),
                ]);
            }

            fclose($out);
        }, 'received-applications-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
