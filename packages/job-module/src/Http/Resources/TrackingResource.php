<?php

namespace Thinker\JobModule\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Thinker\JobModule\Enums\ApplicationStatus;
use Thinker\JobModule\Models\JobApplication;

/** What the applicant may see: no notes, no answers. @mixin JobApplication */
class TrackingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'reference_code' => $this->reference_code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'applied_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->reviewed_at?->toIso8601String(),
            'listing' => [
                'title' => $this->listing?->title,
                'organization' => $this->listing?->organization,
                'slug' => $this->listing?->slug,
            ],
            'interview_rounds' => $this->status === ApplicationStatus::Interview
                ? $this->interviewRounds->map->toPublicArray()->values()
                : [],
        ];
    }
}
