<?php

namespace Thinker\JobModule\Actions;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Thinker\JobModule\Enums\InterviewFormat;
use Thinker\JobModule\Enums\MeetingPlatform;
use Thinker\JobModule\Events\InterviewScheduled;
use Thinker\JobModule\Models\InterviewRound;
use Thinker\JobModule\Models\JobApplication;
use Thinker\JobModule\Support\Rules;

/** Replace an application's interview rounds (1 to 5). Empty rounds are skipped. */
class ScheduleInterviews
{
    /**
     * @param  array<int, array<string, mixed>>  $rounds
     * @return Collection<int, InterviewRound>
     */
    public function handle(JobApplication $application, array $rounds): Collection
    {
        $rounds = array_values(array_filter($rounds, fn ($r) => is_array($r) && array_filter(
            array_intersect_key($r, array_flip(InterviewRound::FIELDS)),
            fn ($v) => $v !== null && $v !== ''
        )));

        Validator::make(['interview_rounds' => $rounds], [
            'interview_rounds' => ['array', 'max:'.Rules::MAX_INTERVIEW_ROUNDS],
            ...Rules::interviewRound('interview_rounds.*.'),
        ])->validate();

        $total = count($rounds);
        $default = (string) config('job-module.default_timezone', 'CAT');

        $application->interviewRounds()->delete();

        $created = collect();
        foreach ($rounds as $i => $raw) {
            $data = array_intersect_key($raw, array_flip(InterviewRound::FIELDS));
            $data = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);

            if (empty($data['format'])) {
                $data['format'] = ! empty($data['meeting_link']) || ! empty($data['platform'])
                    ? InterviewFormat::Online->value
                    : (! empty($data['location']) || ! empty($data['map_url']) ? InterviewFormat::Physical->value : null);
            }
            if (($data['format'] ?? null) === InterviewFormat::Online->value && empty($data['platform'])) {
                $data['platform'] = MeetingPlatform::guessFromLink($data['meeting_link'] ?? null)?->value;
            }
            $data['timezone'] = strtoupper((string) ($data['timezone'] ?? '')) ?: $default;

            $created->push($application->interviewRounds()->create($data + [
                'round_number' => $i + 1,
                'rounds_total' => $total,
            ]));
        }

        $application->unsetRelation('interviewRounds');

        if ($created->isNotEmpty()) {
            InterviewScheduled::dispatch($application, $created);
        }

        return $created;
    }
}
