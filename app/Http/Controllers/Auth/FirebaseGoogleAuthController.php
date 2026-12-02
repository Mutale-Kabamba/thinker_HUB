<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\NewStudentRegistrationAlertMail;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\PaymentApprovalMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Factory;
use Throwable;

class FirebaseGoogleAuthController extends Controller
{
    /**
     * Handle Firebase Google sign-in by verifying ID token server-side.
     *
     * @throws ValidationException
     */
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string'],
            'course_id' => ['nullable', 'integer'],
            'track' => ['nullable', 'in:Beginner,Intermediate,Advanced'],
            'accept_terms' => ['nullable', 'boolean'],
            'accept_requirements' => ['nullable', 'boolean'],
        ]);

        $serviceAccount = $this->resolveServiceAccountCredentials(
            (string) config('services.firebase.credentials'),
            (string) config('services.firebase.credentials_json'),
            (string) config('services.firebase.credentials_json_base64'),
        );

        if ($serviceAccount === null) {
            return response()->json([
                'message' => 'Firebase server credentials are not configured correctly. Set FIREBASE_CREDENTIALS to a valid JSON file path, or provide FIREBASE_CREDENTIALS_JSON / FIREBASE_CREDENTIALS_JSON_BASE64 in your environment.',
            ], 500);
        }

        try {
            $firebaseAuth = (new Factory())
                ->withServiceAccount($serviceAccount)
                ->createAuth();
        } catch (Throwable) {
            return response()->json([
                'message' => 'Firebase server credentials are not configured correctly. Check FIREBASE_CREDENTIALS / FIREBASE_CREDENTIALS_JSON values on this environment.',
            ], 500);
        }

        try {
            $verifiedToken = $firebaseAuth->verifyIdToken($data['id_token'], true);
        } catch (FailedToVerifyToken) {
            return response()->json([
                'message' => 'Could not verify Google sign-in token. Please try again.',
            ], 422);
        }

        $claims = $verifiedToken->claims();
        $uid = (string) ($claims->get('sub') ?? '');
        $email = strtolower((string) ($claims->get('email') ?? ''));
        $name = trim((string) ($claims->get('name') ?? ''));

        if ($uid === '' || $email === '') {
            return response()->json([
                'message' => 'Google account is missing required profile data (email/uid).',
            ], 422);
        }

        $user = User::query()
            ->where('firebase_uid', $uid)
            ->orWhere('email', $email)
            ->first();

        $created = false;

        if (! $user) {
            $courseId = $data['course_id'] ?? null;
            $track = $data['track'] ?? null;
            $acceptedTerms = (bool) ($data['accept_terms'] ?? false);
            $acceptedRequirements = (bool) ($data['accept_requirements'] ?? false);

            if (! $courseId || ! $track || ! $acceptedTerms || ! $acceptedRequirements) {
                return response()->json([
                    'message' => 'Complete setup fields (Course, Level, and agreements) before continuing with Google.',
                ], 422);
            }

            $courseQuery = Course::query()
                ->whereKey((int) $courseId)
                ->where('is_active', true);

            if (Schema::hasColumn('courses', 'is_open_enrollment')) {
                $courseQuery->where(function ($query): void {
                    $query
                        ->where('is_open_enrollment', true)
                        ->orWhereNull('is_open_enrollment');
                });
            }

            $course = $courseQuery->first();

            if (! $course) {
                return response()->json([
                    'message' => 'The selected course is not available for public enrollment.',
                ], 422);
            }

            $requiresPaymentApproval = $course->requiresPaymentApproval();

            if ($requiresPaymentApproval) {
                $request->session()->put('pending_registration', [
                    'name' => $name !== '' ? $name : Str::before($email, '@'),
                    'email' => $email,
                    'firebase_uid' => $uid,
                    'password' => Str::random(64),
                    'track' => $track,
                    'course_id' => $course->id,
                ]);

                return response()->json([
                    'redirect' => route('checkout.show', [$course, 'track' => $track], absolute: false),
                    'message' => 'Proceeding to course payment gateway.',
                ]);
            }

            $user = User::create([
                'name' => $name !== '' ? $name : Str::before($email, '@'),
                'email' => $email,
                'firebase_uid' => $uid,
                'password' => Str::random(64),
                'role' => 'student',
                'track' => $track,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            Enrollment::firstOrCreate([
                'user_id' => $user->id,
                'course_id' => $course->id,
            ]);

            $this->notifyAdminsAboutNewStudent($user, $course, false);

            $created = true;
        } else {
            $updateData = [];

            if (! $user->firebase_uid) {
                $updateData['firebase_uid'] = $uid;
            }

            // Google has already verified the email — always ensure it is marked verified
            // regardless of whether a previous action cleared it (e.g. email change in profile).
            $updateData['email_verified_at'] = $user->email_verified_at ?? now();

            if ($name !== '' && ($user->name === '' || str_contains($user->name, '@'))) {
                $updateData['name'] = $name;
            }

            $user->forceFill($updateData)->save();
        }

        // Google email is always verified — mark it on every login path before any redirect
        if (method_exists($user, 'hasVerifiedEmail') && ! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        if ($user->role === 'student' && ! $user->is_active) {
            $course = $user->courses()->first();

            Auth::login($user, true);
            $request->session()->regenerate();

            if ($course) {
                return response()->json([
                    'redirect' => route('checkout.show', [$course, 'track' => $user->track], absolute: false),
                    'message' => 'Proceeding to course payment gateway.',
                ]);
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $intended = (string) $request->session()->pull('url.intended', '');
        if ($intended === '' || str_contains($intended, '/learn/offline') || str_contains($intended, '/offline.html')) {
            $intended = route('dashboard', absolute: false);
        }

        return response()->json([
            'redirect' => $intended,
            'message' => 'Signed in successfully.',
        ]);
    }

    private function notifyAdminsAboutNewStudent(User $student, Course $course, bool $requiresPaymentApproval): void
    {
        $recipientConfig = (string) config('mail.admin_to', config('mail.contact_to', config('mail.from.address')));
        $recipients = collect(explode(',', $recipientConfig))
            ->map(static fn (string $email): string => trim($email))
            ->filter(static fn (string $email): bool => $email !== '')
            ->values()
            ->all();

        if ($recipients === []) {
            return;
        }

        $instructorContacts = $course->instructors()
            ->orderBy('name')
            ->get(['name', 'email'])
            ->map(static fn (User $instructor): string => trim($instructor->name.' <'.$instructor->email.'>'))
            ->all();

        try {
            Mail::to($recipients)->queue(new NewStudentRegistrationAlertMail(
                student: $student,
                course: $course,
                requiresPaymentApproval: $requiresPaymentApproval,
                instructorContacts: $instructorContacts,
            ));
        } catch (\Throwable $exception) {
            Log::error('Failed to send new student registration alert.', [
                'student_id' => $student->id,
                'course_id' => $course->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, mixed>|string|null
     */
    private function resolveServiceAccountCredentials(
        string $configuredPath,
        string $credentialsJson,
        string $credentialsJsonBase64,
    ): array|string|null
    {
        $inlineJson = $this->parseServiceAccountJson($credentialsJson);

        if ($inlineJson !== null) {
            return $inlineJson;
        }

        $decodedJson = base64_decode(trim($credentialsJsonBase64), true);

        if (is_string($decodedJson)) {
            $decodedCredentials = $this->parseServiceAccountJson($decodedJson);

            if ($decodedCredentials !== null) {
                return $decodedCredentials;
            }
        }

        // Support passing raw JSON in FIREBASE_CREDENTIALS for platforms that do not expose files.
        $configuredJson = $this->parseServiceAccountJson($configuredPath);

        if ($configuredJson !== null) {
            return $configuredJson;
        }

        $candidates = [];

        $trimmed = trim($configuredPath);

        if ($trimmed !== '') {
            $candidates[] = $trimmed;
            $candidates[] = base_path($trimmed);
            $candidates[] = storage_path($trimmed);
        }

        $candidates[] = storage_path('app/firebase-service-account.json');
        $candidates[] = storage_path('app/firebase-admin.json');
        $candidates[] = base_path('firebase-service-account.json');

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseServiceAccountJson(string $json): ?array
    {
        $trimmed = trim($json);

        if ($trimmed === '' || ! str_starts_with($trimmed, '{')) {
            return null;
        }

        $decoded = json_decode($trimmed, true);

        if (! is_array($decoded) || ($decoded['type'] ?? null) !== 'service_account') {
            return null;
        }

        return $decoded;
    }
}
