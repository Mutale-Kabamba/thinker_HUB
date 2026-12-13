<?php

namespace Thinker\JobModule\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Thinker\JobModule\Enums\ApplicationMode;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Models\JobListing;

/** @mixin JobListing */
class ListingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $mode = $this->effectiveApplicationMode();
        $canManage = $request->user() && (JobModule::isAdmin($request->user()) || $this->isOwnedBy($request->user()));

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'title' => $this->title,
            'summary' => $this->summary,
            'description' => $this->description,
            'opportunity_type' => $this->opportunity_type,
            'opportunity_type_label' => $this->opportunityTypeLabel(),
            'organization' => $this->organization,
            'work_mode' => $this->work_mode,
            'location' => $this->location,
            'compensation' => $this->compensation,
            'deadline' => $this->deadline?->toDateString(),
            'is_expired' => $this->isExpired(),
            'status' => $this->displayStatus()->value,
            'accepting_applications' => $this->isAcceptingApplications(),
            'application_mode' => $mode->value,
            'application_email' => $this->when($mode === ApplicationMode::Email, $this->application_email),
            'application_email_subject' => $this->when($mode === ApplicationMode::Email, fn () => $this->emailSubject()),
            'required_documents_checklist' => $this->when($mode === ApplicationMode::Email, $this->required_documents_checklist ?? []),
            'external_url' => $this->when($mode === ApplicationMode::ExternalLink, $this->external_url),
            'application_instructions' => $this->when($mode !== ApplicationMode::PlatformForm, $this->application_instructions),
            'form' => $this->when($mode === ApplicationMode::PlatformForm, fn () => $this->formSchema()->toArray()),
            'notification_email' => $this->when($canManage, $this->notification_email),
            'submitted_at' => $this->when($canManage, fn () => $this->submitted_at?->toIso8601String()),
            'approved_at' => $this->when($canManage, fn () => $this->approved_at?->toIso8601String()),
            'applications_count' => $this->when($canManage && isset($this->applications_count), fn () => $this->applications_count),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
