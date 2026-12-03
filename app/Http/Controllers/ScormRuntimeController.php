<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\ResourceDownload;
use App\Models\ScormAttempt;
use App\Models\ScormPackage;
use App\Services\ScormPackageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ScormRuntimeController extends Controller
{
    public function __construct(private readonly ScormPackageService $scormService)
    {
    }

    /**
     * Serve extracted SCORM / xAPI package files same-origin so window.parent.API
     * and window.parent.API_1484_11 work seamlessly even when files live on S3 / Cloudflare R2.
     */
    public function content(Request $request, ScormPackage $package, string $path = ''): Response
    {
        $rawPath = str_replace('\\', '/', $path !== '' ? $path : (string) $package->entry_point);
        // Strip any embedded query string from manifest hrefs before resolving storage object key
        [$rawPath] = explode('?', $rawPath, 2);
        $segments = array_values(array_filter(
            explode('/', ltrim($rawPath, '/')),
            static fn (string $seg): bool => $seg !== '' && $seg !== '.'
        ));

        if ($segments === [] || in_array('..', $segments, true)) {
            abort(403, 'Invalid SCORM asset path.');
        }

        $cleanPath = implode('/', $segments);
        $primaryDisk = $package->storage_disk ?: 'public';
        $candidateDisks = array_values(array_unique([$primaryDisk, 'public', 'r2', 'local']));
        $candidatePaths = array_values(array_unique([$cleanPath, rawurldecode($cleanPath)]));

        $disk = null;
        $fullPath = null;
        $resolvedPath = $cleanPath;

        foreach ($candidateDisks as $diskName) {
            try {
                $probe = Storage::disk($diskName);
                foreach ($candidatePaths as $candidate) {
                    $key = trim((string) $package->storage_path, '/') . '/' . ltrim($candidate, '/');
                    if ($probe->exists($key)) {
                        $disk = $probe;
                        $fullPath = $key;
                        $resolvedPath = $candidate;
                        break 2;
                    }
                }
            } catch (\Throwable) {
                continue;
            }
        }

        if ($disk === null || $fullPath === null) {
            abort(404, 'SCORM asset not found.');
        }

        $ext = strtolower(pathinfo($resolvedPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'html', 'htm', 'xhtml' => 'text/html; charset=UTF-8',
            'js', 'mjs' => 'application/javascript; charset=UTF-8',
            'css' => 'text/css; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'xml' => 'application/xml; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'mp4', 'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'mp3', 'm4a' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'vtt' => 'text/vtt; charset=UTF-8',
            'srt' => 'text/plain; charset=UTF-8',
            'woff2' => 'font/woff2',
            'woff' => 'font/woff',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf',
            'eot' => 'application/vnd.ms-fontobject',
            'wasm' => 'application/wasm',
            'pdf' => 'application/pdf',
            default => $disk->mimeType($fullPath) ?: 'application/octet-stream',
        };

        $contents = $disk->get($fullPath);
        $size = strlen($contents);
        $baseHeaders = [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=3600',
            'Accept-Ranges' => 'bytes',
            'X-Frame-Options' => 'SAMEORIGIN',
        ];

        $rangeHeader = $request->header('Range');
        if ($rangeHeader && $size > 0 && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $m)) {
            $start = $m[1] !== '' ? (int) $m[1] : 0;
            $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : ($size - 1);

            if ($m[1] === '' && $m[2] !== '') {
                $suffixLen = min((int) $m[2], $size);
                $start = $size - $suffixLen;
                $end = $size - 1;
            }

            if ($start > $end || $start >= $size) {
                return response('', 416, array_merge($baseHeaders, [
                    'Content-Range' => "bytes */{$size}",
                ]));
            }

            $length = ($end - $start) + 1;

            return response(substr($contents, $start, $length), 206, array_merge($baseHeaders, [
                'Content-Length' => (string) $length,
                'Content-Range' => "bytes {$start}-{$end}/{$size}",
            ]));
        }

        return response($contents, 200, array_merge($baseHeaders, [
            'Content-Length' => (string) $size,
        ]));
    }

    /**
     * Persist SCORM 1.2 / 2004 CMI elements from the browser JS Runtime API adapter.
     */
    public function commit(Request $request, ScormAttempt $attempt): JsonResponse
    {
        $user = $request->user();
        if (! $user || ((int) $attempt->user_id !== (int) $user->id && ! $user->isAdmin())) {
            abort(403);
        }

        $validated = $request->validate([
            'cmi' => ['required', 'array'],
        ]);

        $updated = $this->scormService->commitCmiData($attempt, $validated['cmi']);
        $progressPercent = $this->scormService->estimateProgressPercent($updated, $validated['cmi']);

        return response()->json([
            'status' => 'ok',
            'attempt_id' => $updated->id,
            'lesson_status' => $updated->lesson_status,
            'score_raw' => $updated->score_raw,
            'lesson_location' => $updated->lesson_location,
            'progress_percent' => $progressPercent,
            'completed' => $updated->isCompletedOrPassed(),
        ]);
    }

    /**
     * Ingest an xAPI (Tin Can) statement emitted by an xAPI module.
     */
    public function xapi(Request $request, ScormAttempt $attempt): JsonResponse
    {
        $user = $request->user();
        if (! $user || ((int) $attempt->user_id !== (int) $user->id && ! $user->isAdmin())) {
            abort(403);
        }

        $payload = $request->all();
        $updated = $this->scormService->recordXapiStatement($attempt, $payload);

        return response()->json([
            'status' => 'ok',
            'attempt_id' => $updated->id,
            'lesson_status' => $updated->lesson_status,
            'score_raw' => $updated->score_raw,
            'completed' => $updated->isCompletedOrPassed(),
        ]);
    }

    /**
     * Track and serve a downloadable lesson resource file (PDF, worksheet, offline packet).
     */
    public function downloadLessonResource(Request $request, Lesson $lesson, int $index): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(403);
        }

        $files = is_array($lesson->resource_files) ? array_values($lesson->resource_files) : [];
        if (empty($files) && is_array($lesson->attachments)) {
            $files = array_values($lesson->attachments);
        }

        $entry = $files[$index] ?? null;
        if (! $entry) {
            abort(404, 'Resource file not found.');
        }

        $path = is_array($entry) ? (string) ($entry['path'] ?? $entry['file_path'] ?? '') : (string) $entry;
        $name = is_array($entry) ? (string) ($entry['name'] ?? basename($path)) : basename($path);

        ResourceDownload::create([
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id ?? $lesson->course?->tenant_id,
            'course_id' => $lesson->course_id,
            'lesson_id' => $lesson->id,
            'file_name' => $name ?: 'resource',
            'file_path' => $path,
            'downloaded_at' => now(),
        ]);

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return redirect()->away($path);
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            abort(404, 'File does not exist in storage.');
        }

        return $disk->download($path, $name ?: basename($path));
    }
}
