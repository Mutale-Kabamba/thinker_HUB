<?php

namespace Thinker\JobModule\Services;

use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Thinker\JobModule\Models\JobListing;

class ApplicationCsvExporter
{
    /** Prefix cells that a spreadsheet would run as a formula. */
    public static function sanitize(mixed $value): string
    {
        $str = is_bool($value) ? ($value ? 'Yes' : 'No') : (is_array($value) ? implode(', ', array_map('strval', $value)) : (string) $value);
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    /** @return array<int, array<int, string>> Header row first. */
    public function rows(JobListing $listing): array
    {
        $fields = $listing->formSchema()->fields;
        $header = ['Reference Code', 'Applicant Name', 'Email', 'Phone', 'Status', 'Applied At'];
        foreach ($fields as $field) {
            $header[] = $field->label;
        }
        $header[] = 'Documents Uploaded';

        $rows = [array_map([self::class, 'sanitize'], $header)];

        foreach ($listing->applications()->with('documents')->latest('id')->get() as $application) {
            $answers = [];
            foreach ((array) ($application->answers ?? []) as $answer) {
                if (is_array($answer) && isset($answer['key'])) {
                    $answers[(string) $answer['key']] = $answer['value'] ?? '';
                }
            }

            $row = [
                $application->reference_code,
                $application->applicant_name,
                $application->applicant_email,
                $application->applicant_phone ?? '',
                $application->status->label(),
                $application->created_at?->toDateTimeString() ?? '',
            ];
            foreach ($fields as $field) {
                $row[] = $answers[$field->key] ?? '';
            }
            $row[] = $application->documents->map(fn ($d) => $d->label.': '.$d->original_name)->implode(' | ');

            $rows[] = array_map([self::class, 'sanitize'], $row);
        }

        return $rows;
    }

    public function download(JobListing $listing): StreamedResponse
    {
        $rows = $this->rows($listing);
        $filename = (Str::slug($listing->title) ?: 'listing').'-applications.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
