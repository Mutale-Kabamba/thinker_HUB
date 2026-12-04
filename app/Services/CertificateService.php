<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class CertificateService
{
    /**
     * Certificate eligibility rule:
     * Enrolled + course completed (either 1. X/X scheduled sessions attended/completed OR 2. Instructor marks as completed)
     *
     * @return array{eligible: bool, is_instructor_completed: bool, is_all_sessions_done: bool, completed_at: mixed, progress: array<string, mixed>, sessions: array<string, mixed>, attendance: array<string, mixed>, reasons: list<string>}
     */
    public function eligibility(User $user, Course $course): array
    {
        $progress = $user->courseProgress($course);
        $sessionsProgress = $user->courseSessionsProgress($course);
        $attendance = $user->courseAttendance($course);
        $enrollment = Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        $reasons = [];

        if (! $enrollment) {
            $reasons[] = 'Enroll in the course first';
        }

        $isCourseCompleted = $sessionsProgress['is_completed'];

        if (! $isCourseCompleted) {
            if ($sessionsProgress['total'] > 0) {
                $reasons[] = "Complete all scheduled sessions ({$sessionsProgress['completed']}/{$sessionsProgress['total']}) or have your instructor mark course completion";
            } else {
                $reasons[] = 'Program completion must be signed off by your instructor';
            }
        }

        $isEligible = (bool) $enrollment && $isCourseCompleted;

        return [
            'eligible' => $isEligible,
            'is_instructor_completed' => $sessionsProgress['is_instructor_completed'],
            'is_all_sessions_done' => $sessionsProgress['is_all_sessions_done'],
            'completed_at' => $enrollment?->completed_at,
            'progress' => $progress,
            'sessions' => $sessionsProgress,
            'attendance' => $attendance,
            'reasons' => $reasons,
        ];
    }

    /**
     * Idempotently issue a certificate for a completed course.
     * Requires the course to be completed (all scheduled sessions done or instructor marked complete).
     */
    public function issue(User $user, Course $course, bool $force = false): ?Certificate
    {
        $enrollment = Enrollment::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if (! $enrollment) {
            return null;
        }

        // Completion is required unless force-issued by instructor
        if (! $force && ! $user->hasCompletedCourse($course)) {
            return null;
        }

        if ($enrollment->completed_at === null) {
            $enrollment->update(['completed_at' => now()]);
        }

        $existing = Certificate::query()
            ->where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        try {
            return Certificate::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'course_id' => $course->id,
                ],
                [
                    'verification_code' => $this->generateVerificationCode($course, $user),
                    'issued_at' => now(),
                ],
            );
        } catch (QueryException $e) {
            // Concurrent issue hit the unique(user_id, course_id) constraint —
            // the other request's row wins.
            report($e);

            return Certificate::query()
                ->where('user_id', $user->id)
                ->where('course_id', $course->id)
                ->first();
        }
    }

    /**
     * Assemble normalized render, QR, signature, module, and skill data for certificate display, PDF, and verification.
     *
     * @return array<string, mixed>
     */
    public function buildPresentationData(Certificate $certificate, bool $embedAssets = false): array
    {
        $certificate->loadMissing(['user', 'course.instructors', 'course.sections', 'course.lessons']);

        $course = $certificate->course;
        $student = $certificate->user;

        $courseTitle = trim((string) ($course?->title ?: 'Course'));
        $courseCode = trim((string) ($course?->code ?: ''));

        $keyModules = [];
        if ($course) {
            $sectionTitles = $course->sections
                ->pluck('title')
                ->map(fn ($t) => trim((string) $t))
                ->filter()
                ->values();

            if ($sectionTitles->isEmpty()) {
                $sectionTitles = $course->lessons
                    ->sortBy('order_column')
                    ->pluck('title')
                    ->map(fn ($t) => trim((string) $t))
                    ->filter()
                    ->values();
            }

            $keyModules = $sectionTitles->take(3)->all();
        }

        $rawSkills = trim(strip_tags((string) ($course?->key_outcome ?: $course?->overview ?: $course?->description ?: '')));
        $skillsEarned = $rawSkills !== ''
            ? Str::limit(preg_replace('/\s+/', ' ', $rawSkills) ?: $rawSkills, 130)
            : 'practical digital competencies and applied project delivery';
        $skillsEarned = rtrim($skillsEarned, '. ');

        $issuedDate = ($certificate->issued_at ?? now())->format('F j, Y');
        $platformName = config('app.name', 'think.er HUB');

        // Signer 1: Course Instructor (with fallback if multiple or unassigned)
        $instructor = $course?->instructors->first();
        $instructorName = trim((string) ($instructor?->name ?: ($course?->course_by ?: 'Course Instructor')));

        // Signer 2: Admin signer matching pre-printed Mutale Kabamba / thinker HUB Admin slot
        $adminSigner = User::query()
            ->where('role', 'admin')
            ->where('name', 'like', '%Mutale Kabamba%')
            ->first()
            ?? User::query()->where('role', 'admin')->whereNotNull('signature_path')->first()
            ?? User::query()->where('role', 'admin')->first();

        $templatePath = public_path('images/cert/2.png');
        $logoPath = public_path('images/logos/green.png');
        $parisiennePath = public_path('images/cert/Parisienne-Regular.ttf');
        $parisiennePublicRel = 'images/cert/Parisienne-Regular.ttf';
        if (! is_file($parisiennePath)) {
            $parisiennePath = public_path('fonts/filament/filament/inter/Parisienne-Regular.ttf');
            $parisiennePublicRel = 'fonts/filament/filament/inter/Parisienne-Regular.ttf';
        }
        $ryePath = public_path('images/cert/Rye-Regular.ttf');
        $ryePublicRel = 'images/cert/Rye-Regular.ttf';
        if (! is_file($ryePath)) {
            $ryePath = public_path('fonts/filament/filament/inter/Rye-Regular.ttf');
            $ryePublicRel = 'fonts/filament/filament/inter/Rye-Regular.ttf';
        }

        $assetVersionSuffix = static fn (string $path): string => is_file($path) ? ('?v=' . (int) (@filemtime($path) ?: 1)) : '';

        return [
            'platform' => $platformName,
            'student_name' => trim((string) ($student?->name ?: 'Student')),
            'course_title' => $courseTitle,
            'course_code' => $courseCode,
            'key_modules' => $keyModules,
            'skills_earned' => $skillsEarned,
            'issued_date' => $issuedDate,
            'verification_code' => $certificate->verification_code,
            'verification_url' => $certificate->verificationUrl(),
            'qr_data_uri' => $certificate->qrCodeDataUri(),
            'instructor_name' => $instructorName,
            'instructor_signature_uri' => $embedAssets
                ? $instructor?->signatureDataUri()
                : ($instructor?->signatureDataUri() ?: $instructor?->signatureUrl()),
            'admin_name' => trim((string) ($adminSigner?->name ?: 'Mutale Kabamba')),
            'admin_signature_uri' => $embedAssets
                ? $adminSigner?->signatureDataUri()
                : ($adminSigner?->signatureDataUri() ?: $adminSigner?->signatureUrl()),
            'template_data_uri' => $embedAssets
                ? $this->resolvedPdfTemplateDataUri($templatePath)
                : (is_file($templatePath) ? asset('images/cert/2.png') . $assetVersionSuffix($templatePath) : null),
            'logo_data_uri' => $embedAssets && is_file($logoPath)
                ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath))
                : (is_file($logoPath) ? asset('images/logos/green.png') . $assetVersionSuffix($logoPath) : null),
            'parisienne_font_path' => is_file($parisiennePath) ? $parisiennePath : null,
            'parisienne_font_url' => asset($parisiennePublicRel) . $assetVersionSuffix($parisiennePath),
            'rye_font_path' => is_file($ryePath) ? $ryePath : null,
            'rye_font_url' => is_file($ryePath) ? asset($ryePublicRel) . $assetVersionSuffix($ryePath) : null,
        ];
    }

    /**
     * Optimize ultra-high-res certificate background PNGs into a cached print-DPI JPEG
     * so Dompdf renders A4 landscape PDFs quickly without loading a 30+ MB image every request.
     */
    private function resolvedPdfTemplateDataUri(string $templatePath): ?string
    {
        if (! is_file($templatePath)) {
            return null;
        }

        if (extension_loaded('gd')) {
            try {
                $mtime = (int) (@filemtime($templatePath) ?: 0);
                $cacheDir = storage_path('app/cert-cache');
                if (! is_dir($cacheDir)) {
                    @mkdir($cacheDir, 0775, true);
                }

                $cachedPath = $cacheDir . DIRECTORY_SEPARATOR . "cert_bg_{$mtime}.jpg";
                if (! is_file($cachedPath)) {
                    $prevLimit = ini_get('memory_limit');
                    @ini_set('memory_limit', '512M');

                    $src = @imagecreatefrompng($templatePath);
                    if ($src !== false) {
                        $srcW = imagesx($src);
                        $srcH = imagesy($src);
                        $targetW = min(2480, $srcW);
                        $targetH = (int) round(($srcH / max(1, $srcW)) * $targetW);

                        $dst = imagecreatetruecolor($targetW, $targetH);
                        $white = imagecolorallocate($dst, 255, 255, 255);
                        imagefill($dst, 0, 0, $white);
                        imagealphablending($dst, true);
                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);
                        imagejpeg($dst, $cachedPath, 92);

                        imagedestroy($src);
                        imagedestroy($dst);
                    }

                    if (is_string($prevLimit) && $prevLimit !== '') {
                        @ini_set('memory_limit', $prevLimit);
                    }
                }

                if (is_file($cachedPath)) {
                    return 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($cachedPath));
                }
            } catch (\Throwable) {
                // Fall back to direct PNG below
            }
        }

        return 'data:image/png;base64,' . base64_encode((string) file_get_contents($templatePath));
    }

    /**
     * Auto certificate code matching [Course Code + 3 random digits + Student Initials].
     */
    private function generateVerificationCode(Course $course, User $user): string
    {
        $codePrefix = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $course->code));
        if ($codePrefix === '') {
            $codePrefix = 'THB';
        }
        $codePrefix = substr($codePrefix, 0, 10);

        $initials = collect(preg_split('/\s+/', trim((string) $user->name)) ?: [])
            ->filter()
            ->map(static fn (string $part): string => strtoupper(preg_replace('/[^A-Za-z]/', '', substr($part, 0, 1)) ?: ''))
            ->filter()
            ->take(3)
            ->implode('');

        if ($initials === '') {
            $initials = 'ST';
        }

        do {
            $digits = str_pad((string) random_int(0, 999), 3, '0', STR_PAD_LEFT);
            $code = "{$codePrefix}-{$digits}{$initials}";
        } while (Certificate::query()->where('verification_code', $code)->exists());

        return $code;
    }
}
