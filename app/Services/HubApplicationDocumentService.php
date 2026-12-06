<?php

namespace App\Services;

use App\Models\HubOpportunityApplication;
use App\Support\DocumentResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class HubApplicationDocumentService
{
    /**
     * Build and stream a ZIP archive of uploaded documents for one or more Hub applications.
     *
     * @param  Collection<int, HubOpportunityApplication>|array<int, HubOpportunityApplication>  $applications
     */
    public static function downloadZip(Collection|array $applications, string $zipNamePrefix = 'Applicant_Documents'): ?StreamedResponse
    {
        $records = is_array($applications) ? collect($applications) : $applications;

        if ($records->isEmpty()) {
            return null;
        }

        $tempDir = storage_path('app/temp');
        if (! is_dir($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $tempZipPath = $tempDir . DIRECTORY_SEPARATOR . uniqid('hub_app_docs_', true) . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($tempZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $single = $records->count() === 1;
        $filesAdded = 0;

        foreach ($records as $application) {
            if (! $application instanceof HubOpportunityApplication) {
                continue;
            }

            $docs = is_array($application->documents) ? $application->documents : [];
            if ($docs === []) {
                continue;
            }

            $folderPrefix = $single
                ? ''
                : (Str::slug($application->reference_code . '_' . $application->applicant_name, '_') . '/');

            $usedEntryNames = [];

            foreach ($docs as $idx => $doc) {
                if (! is_array($doc) || empty($doc['path'])) {
                    continue;
                }

                $preferredDisk = (string) ($doc['disk'] ?? 'local');
                [$disk, $resolvedPath, , $localAbs] = DocumentResponse::resolveFile((string) $doc['path'], $preferredDisk);

                if (! $resolvedPath && ! $localAbs) {
                    continue;
                }

                $labelPart = Str::slug((string) ($doc['label'] ?? ('Document_' . ($idx + 1))), '_');
                $origName = (string) ($doc['original_name'] ?? basename((string) $doc['path']));
                $ext = strtolower((string) (pathinfo($origName, PATHINFO_EXTENSION) ?: pathinfo((string) $resolvedPath, PATHINFO_EXTENSION) ?: 'bin'));
                $baseName = Str::slug(pathinfo($origName, PATHINFO_FILENAME) ?: ('file_' . ($idx + 1)), '_');

                $candidate = "{$folderPrefix}{$labelPart}_{$baseName}.{$ext}";
                $counter = 2;
                while (isset($usedEntryNames[$candidate])) {
                    $candidate = "{$folderPrefix}{$labelPart}_{$baseName}_{$counter}.{$ext}";
                    $counter++;
                }
                $usedEntryNames[$candidate] = true;

                if ($localAbs && is_file($localAbs)) {
                    $zip->addFile($localAbs, $candidate);
                    $filesAdded++;
                } elseif ($disk && $resolvedPath) {
                    try {
                        $contents = $disk->get($resolvedPath);
                        if ($contents !== null && $contents !== false) {
                            $zip->addFromString($candidate, $contents);
                            $filesAdded++;
                        }
                    } catch (\Throwable) {
                        // Skip unreadable cloud object
                    }
                }
            }
        }

        $zip->close();

        if ($filesAdded === 0 || ! is_file($tempZipPath)) {
            @unlink($tempZipPath);

            return null;
        }

        $safePrefix = Str::slug($zipNamePrefix, '_') ?: 'Applicant_Documents';
        $zipFileName = $safePrefix . '_' . now()->format('Ymd_His') . '.zip';

        return response()->streamDownload(function () use ($tempZipPath): void {
            $stream = fopen($tempZipPath, 'rb');
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
            @unlink($tempZipPath);
        }, $zipFileName, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
