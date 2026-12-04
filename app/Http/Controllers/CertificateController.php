<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Enrollment;
use App\Services\CertificateService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CertificateController extends Controller
{
    public function __construct(private readonly CertificateService $certificateService)
    {
    }

    /**
     * Certificate preview/print page AND direct A4 landscape PDF download (?format=pdf).
     * Only the certificate owner (with course completion) or an admin may access it.
     */
    public function download(Request $request, Certificate $certificate): View|Response
    {
        $user = $request->user();

        abort_unless($user, 401);

        $enrollment = Enrollment::query()
            ->where('user_id', $certificate->user_id)
            ->where('course_id', $certificate->course_id)
            ->first();

        $isCompleted = (bool) ($enrollment && $enrollment->completed_at !== null);

        abort_unless(
            $user->role === 'admin' || ($user->id === $certificate->user_id && $isCompleted),
            403,
            'This certificate is locked until the course completion is signed off by your instructor.'
        );

        $wantsPdf = strtolower((string) $request->query('format', '')) === 'pdf';
        $certData = $this->certificateService->buildPresentationData($certificate, embedAssets: $wantsPdf);

        if ($wantsPdf) {
            $safeStudent = Str::slug($certData['student_name']) ?: 'student';
            $safeCode = Str::slug($certData['course_code'] ?: $certData['verification_code']) ?: 'certificate';
            $filename = "{$safeStudent}_{$safeCode}_certificate.pdf";

            $pdf = Pdf::loadView('certificates.certificate', [
                'certificate' => $certificate,
                'cert' => $certData,
                'isPdf' => true,
            ])->setPaper('a4', 'landscape')
                ->setOptions([
                    'isHtml5ParserEnabled' => true,
                    'isRemoteEnabled' => true,
                    'dpi' => 150,
                ]);

            return $pdf->download($filename);
        }

        return view('certificates.certificate', [
            'certificate' => $certificate,
            'cert' => $certData,
            'isPdf' => false,
        ]);
    }

    /**
     * Public authenticity verification page (Option A QR destination):
     * Displays Platform, Course, Student, Instructor, Issue Date, and Verification Code.
     */
    public function verify(string $code): View
    {
        $certificate = Certificate::query()
            ->where('verification_code', $code)
            ->first();

        $enrollment = $certificate ? Enrollment::query()
            ->where('user_id', $certificate->user_id)
            ->where('course_id', $certificate->course_id)
            ->first() : null;

        $isValid = $certificate && $enrollment && $enrollment->completed_at !== null;
        $certData = $isValid ? $this->certificateService->buildPresentationData($certificate) : null;

        return view('certificates.verify', [
            'certificate' => $isValid ? $certificate : null,
            'cert' => $certData,
            'code' => $code,
        ]);
    }
}
