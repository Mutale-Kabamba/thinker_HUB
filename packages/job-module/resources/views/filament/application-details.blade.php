<div class="space-y-4 text-sm">
    <dl class="grid grid-cols-1 gap-2 sm:grid-cols-2">
        <div><dt class="font-medium text-gray-500">Email</dt><dd><a class="text-primary-600 underline" href="mailto:{{ $application->applicant_email }}">{{ $application->applicant_email }}</a></dd></div>
        @if ($application->applicant_phone)
            <div><dt class="font-medium text-gray-500">Phone</dt><dd>{{ $application->applicant_phone }}</dd></div>
        @endif
        <div><dt class="font-medium text-gray-500">Listing</dt><dd>{{ $application->listing?->title }}</dd></div>
        <div><dt class="font-medium text-gray-500">Status</dt><dd>{{ $application->status->label() }}</dd></div>
        <div><dt class="font-medium text-gray-500">Applied</dt><dd>{{ $application->created_at?->format('M j, Y H:i') }}</dd></div>
    </dl>

    @if ($answers = $application->displayAnswers())
        <div>
            <h3 class="mb-1 font-semibold">Answers</h3>
            <dl class="space-y-2">
                @foreach ($answers as $answer)
                    <div>
                        <dt class="font-medium text-gray-500">{{ $answer['label'] }}</dt>
                        <dd class="whitespace-pre-line">{{ $answer['display'] !== '' ? $answer['display'] : '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    @endif

    @if ($application->documents->isNotEmpty())
        <div>
            <h3 class="mb-1 font-semibold">Documents</h3>
            <ul class="space-y-1">
                @foreach ($application->documents as $doc)
                    <li>
                        {{ $doc->label }}:
                        <a class="text-primary-600 underline" target="_blank" rel="noopener"
                           href="{{ route('job-module.web.documents.show', [$application->id, $doc->id]) }}?inline=1">{{ $doc->original_name }}</a>
                        <span class="text-gray-400">({{ number_format($doc->size / 1024, 0) }} KB)</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($application->interviewRounds->isNotEmpty())
        <div>
            <h3 class="mb-1 font-semibold">Interviews</h3>
            <ul class="space-y-1">
                @foreach ($application->interviewRounds as $round)
                    <li>{{ $round->heading() }} · {{ $round->dateLabel() }} {{ $round->timeLabel() }} · {{ $round->whereLabel() }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($application->reviewer_notes)
        <div class="rounded-lg bg-gray-50 p-3 dark:bg-white/5">
            <h3 class="mb-1 font-semibold">Private notes</h3>
            <p class="whitespace-pre-line">{{ $application->reviewer_notes }}</p>
        </div>
    @endif
</div>
