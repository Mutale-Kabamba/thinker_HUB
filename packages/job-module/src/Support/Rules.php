<?php

namespace Thinker\JobModule\Support;

use Illuminate\Validation\Rule;
use Thinker\JobModule\Data\DocumentRequest;
use Thinker\JobModule\Data\FormField;
use Thinker\JobModule\Enums\ApplicationMode;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Enums\InterviewFormat;
use Thinker\JobModule\Enums\InterviewType;
use Thinker\JobModule\Enums\MeetingPlatform;
use Thinker\JobModule\Enums\WorkMode;

/** Shared validation rules, used by the API, Livewire and Filament layers. */
final class Rules
{
    public const MAX_FORM_FIELDS = 30;

    public const MAX_DOCUMENT_REQUESTS = 10;

    public const MAX_INTERVIEW_ROUNDS = 5;

    /** @return array<string, array<int, mixed>> */
    public static function listing(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'title' => [$req, 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:50000'],
            'opportunity_type' => ['sometimes', Rule::in(array_keys((array) config('job-module.opportunity_types')))],
            'organization' => ['nullable', 'string', 'max:255'],
            'work_mode' => ['nullable', Rule::enum(WorkMode::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'compensation' => ['nullable', 'string', 'max:255'],
            'deadline' => ['nullable', 'date'],
            'application_mode' => ['sometimes', Rule::enum(ApplicationMode::class)],
            'application_email' => ['nullable', 'required_if:application_mode,email', 'email', 'max:190'],
            'application_email_subject' => ['nullable', 'string', 'max:255'],
            'required_documents_checklist' => ['nullable', 'array', 'max:20'],
            'required_documents_checklist.*' => ['string', 'max:255'],
            'external_url' => ['nullable', 'required_if:application_mode,external_link', 'url', 'max:500'],
            'application_instructions' => ['nullable', 'string', 'max:5000'],
            'notification_email' => ['nullable', 'email', 'max:190'],
            'form_fields' => ['nullable', 'array', 'max:'.self::MAX_FORM_FIELDS],
            'form_fields.*.label' => ['required', 'string', 'max:255'],
            'form_fields.*.type' => ['nullable', Rule::in(FormField::TYPES)],
            'form_fields.*.options' => ['nullable'],
            'form_fields.*.placeholder' => ['nullable', 'string', 'max:255'],
            'form_fields.*.required' => ['nullable', 'boolean'],
            'document_requests' => ['nullable', 'array', 'max:'.self::MAX_DOCUMENT_REQUESTS],
            'document_requests.*.label' => ['required', 'string', 'max:255'],
            'document_requests.*.accepted_types' => ['nullable', Rule::in(array_keys(DocumentRequest::TYPE_RULES))],
            'document_requests.*.max_size_mb' => ['nullable', 'integer', 'min:1', 'max:'.(int) config('job-module.documents.max_size_mb', 20)],
            'document_requests.*.required' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public static function statusChange(): array
    {
        return [
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'reviewer_notes' => ['nullable', 'string', 'max:5000'],
            'notify_applicant' => ['nullable', 'boolean'],
            'interview_rounds' => ['nullable', 'array', 'max:'.self::MAX_INTERVIEW_ROUNDS],
            ...self::interviewRound('interview_rounds.*.'),
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public static function interviewRound(string $prefix = ''): array
    {
        return [
            $prefix.'title' => ['nullable', 'string', 'max:255'],
            $prefix.'interview_type' => ['nullable', Rule::enum(InterviewType::class)],
            $prefix.'format' => ['nullable', Rule::enum(InterviewFormat::class)],
            $prefix.'date' => ['nullable', 'date'],
            $prefix.'time_slot' => ['nullable', 'string', 'max:20'],
            $prefix.'end_time_slot' => ['nullable', 'string', 'max:20'],
            $prefix.'timezone' => ['nullable', Rule::in(array_keys((array) config('job-module.timezones')))],
            $prefix.'location' => ['nullable', 'string', 'max:255'],
            $prefix.'map_url' => ['nullable', 'url', 'max:500'],
            $prefix.'platform' => ['nullable', Rule::enum(MeetingPlatform::class)],
            $prefix.'meeting_link' => ['nullable', 'url', 'max:500'],
            $prefix.'contact' => ['nullable', 'string', 'max:255'],
            $prefix.'contact_details' => ['nullable', 'string', 'max:255'],
            $prefix.'instructions' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * 15-minute slots from 06:00 to 21:45, as "09:30 AM".
     *
     * @return array<string, string>
     */
    public static function interviewTimeSlots(): array
    {
        $out = [];
        for ($m = 6 * 60; $m <= 21 * 60 + 45; $m += 15) {
            $label = date('h:i A', mktime(intdiv($m, 60), $m % 60));
            $out[$label] = $label;
        }

        return $out;
    }
}
