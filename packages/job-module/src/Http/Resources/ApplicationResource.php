<?php

namespace Thinker\JobModule\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Thinker\JobModule\Models\JobApplication;

/** Employer/admin view of an application. Includes private reviewer notes. @mixin JobApplication */
class ApplicationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'listing_id' => $this->job_listing_id,
            'reference_code' => $this->reference_code,
            'applicant_name' => $this->applicant_name,
            'applicant_email' => $this->applicant_email,
            'applicant_phone' => $this->applicant_phone,
            'answers' => $this->answers ?? [],
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'reviewer_notes' => $this->reviewer_notes,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'documents' => $this->whenLoaded('documents', fn () => $this->documents->map(fn ($d) => [
                'id' => $d->id,
                'key' => $d->key,
                'label' => $d->label,
                'original_name' => $d->original_name,
                'mime_type' => $d->mime_type,
                'size' => $d->size,
            ])),
            'interview_rounds' => $this->whenLoaded('interviewRounds', fn () => $this->interviewRounds->map->toPublicArray()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
