<?php

namespace Thinker\JobModule\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Thinker\JobModule\Facades\JobModule;
use Thinker\JobModule\Http\Resources\TrackingResource;

class TrackingController extends Controller
{
    public function __invoke(Request $request): TrackingResource
    {
        $requireEmail = (bool) config('job-module.tracking.require_email', true);
        $data = $request->validate([
            'reference_code' => ['required', 'string', 'max:32'],
            'email' => [$requireEmail ? 'required' : 'nullable', 'email', 'max:190'],
        ]);

        $application = JobModule::model('application')::query()
            ->whereReference($data['reference_code'])
            ->when($requireEmail || filled($data['email'] ?? null), fn ($q) => $q->whereRaw('LOWER(applicant_email) = ?', [Str::lower(trim((string) $data['email']))]))
            ->with(['listing', 'interviewRounds'])
            ->first();

        abort_if($application === null, 404, 'No application matches that reference code and email.');

        return new TrackingResource($application);
    }
}
