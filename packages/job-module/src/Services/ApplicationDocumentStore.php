<?php

namespace Thinker\JobModule\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Thinker\JobModule\Data\DocumentRequest;
use Thinker\JobModule\Models\ApplicationDocument;
use Thinker\JobModule\Models\JobApplication;

/** Private storage under {base}/{listing_id}/{uuid}.{ext}. Original names are metadata only. */
class ApplicationDocumentStore
{
    public function disk(): string
    {
        return (string) config('job-module.documents.disk', 'local');
    }

    public function store(UploadedFile $file, JobApplication $application, DocumentRequest $request): ApplicationDocument
    {
        $extension = Str::lower($file->getClientOriginalExtension() ?: ($file->guessExtension() ?: 'bin'));
        $directory = trim((string) config('job-module.documents.path', 'job-module/applications'), '/').'/'.$application->job_listing_id;
        $name = Str::uuid()->toString().'.'.$extension;

        $path = Storage::disk($this->disk())->putFileAs($directory, $file, $name);

        /** @var ApplicationDocument $document */
        $document = $application->documents()->create([
            'key' => $request->key,
            'label' => $request->label,
            'disk' => $this->disk(),
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ]);

        return $document;
    }

    public function response(ApplicationDocument $document, bool $inline = false): StreamedResponse
    {
        $disk = Storage::disk($document->disk);
        abort_unless($disk->exists($document->path), 404);

        $headers = ['Content-Type' => $document->mime_type ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff'];

        return $inline
            ? $disk->response($document->path, $document->downloadName(), $headers)
            : $disk->download($document->path, $document->downloadName(), $headers);
    }
}
