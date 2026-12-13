<?php

namespace Thinker\JobModule\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Models\JobListing;
use ZipArchive;

class DocumentZipExporter
{
    public function forApplication(JobApplication $application): BinaryFileResponse
    {
        $name = Str::slug($application->reference_code.'-'.$application->applicant_name) ?: 'application';

        return $this->download(collect([$application]), $name.'-documents.zip', false);
    }

    public function forListing(JobListing $listing): BinaryFileResponse
    {
        $name = Str::slug($listing->title) ?: 'listing';

        return $this->download($listing->applications()->with('documents')->get(), $name.'-documents.zip', true);
    }

    /** @param Collection<int, JobApplication> $applications */
    public function build(Collection $applications, bool $folderPerApplication): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'jm-zip-');
        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create the ZIP archive.');
        }

        $added = 0;
        foreach ($applications as $application) {
            $folder = $folderPerApplication
                ? (Str::slug($application->reference_code.'-'.$application->applicant_name) ?: 'application-'.$application->getKey()).'/'
                : '';
            $used = [];

            foreach ($application->documents as $document) {
                $disk = Storage::disk($document->disk);
                if (! $disk->exists($document->path)) {
                    continue;
                }

                $entry = $document->downloadName();
                $base = $entry;
                $i = 2;
                while (isset($used[$entry])) {
                    $entry = pathinfo($base, PATHINFO_FILENAME)." ({$i}).".pathinfo($base, PATHINFO_EXTENSION);
                    $i++;
                }
                $used[$entry] = true;

                $zip->addFromString($folder.$entry, (string) $disk->get($document->path));
                $added++;
            }
        }

        if ($added === 0) {
            $zip->addFromString('README.txt', "No documents were uploaded.\n");
        }

        $zip->close();

        return $tmp;
    }

    /** @param Collection<int, JobApplication> $applications */
    protected function download(Collection $applications, string $filename, bool $folderPerApplication): BinaryFileResponse
    {
        $path = $this->build($applications, $folderPerApplication);

        return response()->download($path, $filename, ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
