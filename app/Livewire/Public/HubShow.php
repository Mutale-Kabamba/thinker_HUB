<?php

namespace App\Livewire\Public;

use App\Filament\RichEditor\Blocks\HubVideoBlock;
use App\Mail\HubApplicationSubmittedMail;
use App\Mail\NewHubApplicationAlertMail;
use App\Models\HubOpportunityApplication;
use App\Models\HubPost;
use App\Models\HubPostRating;
use App\Models\HubPostReaction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class HubShow extends Component
{
    use WithFileUploads;

    public HubPost $post;

    public string $renderedContent = '';

    /**
     * @var array<int, array{id: string, label: string, level: int}>
     */
    public array $sections = [];

    public string $visitorToken = '';

    public ?string $shareNotice = null;

    public ?string $ratingNotice = null;

    public string $applicantName = '';

    public string $applicantEmail = '';

    public string $applicantPhone = '';

    public array $applicationAnswers = [];

    public array $applicationFiles = [];

    public ?string $submittedReferenceCode = null;

    public bool $applicantEmailSent = false;

    public ?string $applicationError = null;

    public function mount(HubPost $post): void
    {
        if (! app()->runningInConsole()) {
            @set_time_limit(60);
        }

        if (! $post->is_published) {
            abort(404);
        }

        $this->post = $post->load(['author:id,name,email,company,role,profile_photo_path', 'media']);

        $this->visitorToken = $this->resolveOrCreateVisitorToken();

        if ($user = Auth::user()) {
            $this->applicantName = (string) ($user->name ?? '');
            $this->applicantEmail = (string) ($user->email ?? '');
            $this->applicantPhone = (string) ($user->whatsapp_number ?: ($user->phone ?? ''));
        }

        $this->initializeApplicationAnswers();

        $rawRendered = '';
        if (filled($this->post->content)) {
            try {
                $rawRendered = HubVideoBlock::renderRichContent($this->post->content);
            } catch (\Throwable) {
                $rawRendered = (string) $this->post->content;
            }
        }

        [$this->renderedContent, $this->sections] = $this->extractSectionsAndInjectAnchors($rawRendered);
    }

    protected function initializeApplicationAnswers(): void
    {
        $this->applicationAnswers = [];
        foreach ($this->post->normalizedFormFields() as $field) {
            $this->applicationAnswers[$field['key']] = $field['type'] === 'checkbox' ? false : '';
        }
    }

    public function submitApplication(): void
    {
        $this->applicationError = null;

        if ($this->post->type !== 'opportunity' || $this->post->effectiveApplicationMode() !== 'platform_form') {
            $this->applicationError = 'In-platform applications are not enabled for this listing.';

            return;
        }

        if ($this->post->isOpportunityExpired()) {
            $this->applicationError = 'Applications for this opportunity have closed.';

            return;
        }

        $rateKey = 'hub-apply:' . $this->post->id . ':' . (request()->ip() ?? '127.0.0.1');
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $this->applicationError = 'Too many application attempts from your network. Please wait a few minutes and try again.';

            return;
        }

        $formFields = $this->post->normalizedFormFields();
        $docRequests = $this->post->normalizedDocumentRequests();

        $rules = [
            'applicantName' => ['required', 'string', 'max:160'],
            'applicantEmail' => ['required', 'email:rfc', 'max:190'],
            'applicantPhone' => ['nullable', 'string', 'max:60'],
        ];

        $attributes = [
            'applicantName' => 'Full Name',
            'applicantEmail' => 'Email Address',
            'applicantPhone' => 'Phone Number',
        ];

        foreach ($formFields as $field) {
            $fieldPath = 'applicationAnswers.' . $field['key'];
            $attributes[$fieldPath] = $field['label'];
            $req = $field['required'];

            if ($field['type'] === 'checkbox') {
                $rules[$fieldPath] = [$req ? 'accepted' : 'boolean'];

                continue;
            }

            $fieldRules = [$req ? 'required' : 'nullable'];
            match ($field['type']) {
                'url' => $fieldRules = array_merge($fieldRules, ['url', 'max:500']),
                'email' => $fieldRules = array_merge($fieldRules, ['email:rfc', 'max:190']),
                'number' => $fieldRules = array_merge($fieldRules, ['numeric']),
                'select' => $fieldRules = array_merge($fieldRules, ['string', Rule::in($field['options'])]),
                'textarea' => $fieldRules = array_merge($fieldRules, ['string', 'max:5000']),
                default => $fieldRules = array_merge($fieldRules, ['string', 'max:500']),
            };
            $rules[$fieldPath] = $fieldRules;
        }

        foreach ($docRequests as $doc) {
            $docPath = 'applicationFiles.' . $doc['key'];
            $attributes[$docPath] = $doc['label'];
            $rules[$docPath] = [
                $doc['required'] ? 'required' : 'nullable',
                'file',
                'mimes:' . implode(',', $doc['mimes']),
                'max:' . ($doc['max_size_mb'] * 1024),
            ];
        }

        $validated = $this->validate($rules, [], $attributes);
        RateLimiter::hit($rateKey, 600);

        $storedDocuments = [];
        foreach ($docRequests as $doc) {
            $file = $this->applicationFiles[$doc['key']] ?? null;
            if (! $file) {
                continue;
            }

            // Read temporary file metadata before storeAs() moves/removes the livewire-tmp file.
            $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin'));
            $originalName = (string) ($file->getClientOriginalName() ?: ('document.' . $ext));
            $mimeType = (string) ($file->getMimeType() ?: 'application/octet-stream');
            try {
                $fileSize = (int) ($file->getSize() ?: 0);
            } catch (\Throwable) {
                $fileSize = 0;
            }

            $filename = Str::uuid() . '.' . $ext;
            $storedPath = $file->storeAs('hub-applications/' . $this->post->id, $filename, 'local');

            if ($storedPath) {
                if ($fileSize <= 0) {
                    try {
                        $fileSize = (int) \Illuminate\Support\Facades\Storage::disk('local')->size($storedPath);
                    } catch (\Throwable) {
                        $fileSize = 0;
                    }
                }

                $storedDocuments[] = [
                    'key' => $doc['key'],
                    'label' => $doc['label'],
                    'disk' => 'local',
                    'path' => $storedPath,
                    'original_name' => $originalName,
                    'mime_type' => $mimeType,
                    'size' => $fileSize,
                ];
            }
        }

        $structuredAnswers = [];
        foreach ($formFields as $field) {
            $val = $validated['applicationAnswers'][$field['key']] ?? ($field['type'] === 'checkbox' ? false : '');
            $structuredAnswers[] = [
                'key' => $field['key'],
                'label' => $field['label'],
                'type' => $field['type'],
                'value' => $val,
            ];
        }

        $application = HubOpportunityApplication::create([
            'hub_post_id' => $this->post->id,
            'user_id' => Auth::id(),
            'applicant_name' => trim($validated['applicantName']),
            'applicant_email' => trim($validated['applicantEmail']),
            'applicant_phone' => filled($validated['applicantPhone'] ?? null) ? trim((string) $validated['applicantPhone']) : null,
            'answers' => $structuredAnswers,
            'documents' => $storedDocuments,
            'status' => 'submitted',
        ]);

        // 1. Send confirmation email to Applicant
        $this->applicantEmailSent = $this->sendApplicationMail(
            $application->applicant_email,
            new HubApplicationSubmittedMail($application, $this->post),
            'applicant-confirmation',
            $application->reference_code,
        );

        // Space rapid Resend API calls to avoid 2 req/sec bursts
        if (
            config('mail.default') === 'resend'
            && ! app()->runningUnitTests()
            && ! (Mail::getFacadeRoot() instanceof \Illuminate\Support\Testing\Fakes\MailFake)
        ) {
            usleep(550000);
        }

        // 2. Send instant alert email to Employer
        $extra = is_array($this->post->extra) ? $this->post->extra : [];
        $employerEmail = trim((string) ($extra['notification_email'] ?? ''))
            ?: trim((string) ($this->post->author?->email ?? ''));

        if ($employerEmail !== '') {
            $inboxRouteName = ($this->post->author?->isAdmin() ?? false)
                ? 'filament.admin.resources.hub-posts.applications'
                : 'filament.contributor.resources.hub-posts.applications';
            $inboxUrl = \Illuminate\Support\Facades\Route::has($inboxRouteName)
                ? route($inboxRouteName, ['record' => $this->post->id])
                : route('hub.show', $this->post->slug);

            $this->sendApplicationMail(
                $employerEmail,
                new NewHubApplicationAlertMail($application, $this->post, $inboxUrl),
                'employer-alert',
                $application->reference_code,
            );
        }

        $this->applicationFiles = [];
        $this->initializeApplicationAnswers();
        $this->submittedReferenceCode = $application->reference_code;
    }

    protected function sendApplicationMail(string $toEmail, \Illuminate\Mail\Mailable $mailable, string $context, string $referenceCode): bool
    {
        $toEmail = trim($toEmail);
        if ($toEmail === '') {
            return false;
        }

        try {
            Mail::to($toEmail)->send($mailable);
            \Illuminate\Support\Facades\Log::info("Hub application email sent [{$context}]", [
                'to' => $toEmail,
                'reference' => $referenceCode,
                'mailer' => config('mail.default'),
            ]);

            return true;
        } catch (\Throwable $primaryException) {
            \Illuminate\Support\Facades\Log::warning("Primary mailer failed for [{$context}] ({$referenceCode}): {$primaryException->getMessage()}", [
                'to' => $toEmail,
                'mailer' => config('mail.default'),
            ]);

            $isFake = Mail::getFacadeRoot() instanceof \Illuminate\Support\Testing\Fakes\MailFake;
            $smtpHost = trim((string) config('mail.mailers.smtp.host', ''));

            if (! $isFake && config('mail.default') !== 'smtp' && $smtpHost !== '') {
                try {
                    Mail::mailer('smtp')->to($toEmail)->send($mailable);
                    \Illuminate\Support\Facades\Log::info("Hub application email sent via SMTP failover [{$context}]", [
                        'to' => $toEmail,
                        'reference' => $referenceCode,
                    ]);

                    return true;
                } catch (\Throwable $fallbackException) {
                    \Illuminate\Support\Facades\Log::error("SMTP failover also failed for [{$context}] ({$referenceCode}): {$fallbackException->getMessage()}", [
                        'to' => $toEmail,
                    ]);
                }
            }

            return false;
        }
    }

    public function toggleReaction(string $reaction): void
    {
        if (! array_key_exists($reaction, HubPostReaction::REACTIONS)) {
            return;
        }

        [$userId, $visitorKey] = $this->visitorIdentity();

        $existing = HubPostReaction::query()
            ->where('hub_post_id', $this->post->id)
            ->where('visitor_key', $visitorKey)
            ->first();

        if ($existing) {
            if ($existing->reaction === $reaction) {
                $existing->delete();
            } else {
                $existing->update([
                    'reaction' => $reaction,
                    'user_id' => $userId ?? $existing->user_id,
                ]);
            }
        } else {
            HubPostReaction::create([
                'hub_post_id' => $this->post->id,
                'user_id' => $userId,
                'visitor_key' => $visitorKey,
                'reaction' => $reaction,
            ]);
        }
    }

    public function setRating(int $stars): void
    {
        if ($stars < 1 || $stars > 5) {
            return;
        }

        [$userId, $visitorKey] = $this->visitorIdentity();

        HubPostRating::updateOrCreate(
            [
                'hub_post_id' => $this->post->id,
                'visitor_key' => $visitorKey,
            ],
            [
                'user_id' => $userId,
                'rating' => $stars,
            ],
        );

        $this->ratingNotice = "Rated {$stars}/5 — thank you for your feedback!";
    }

    public function clearRating(): void
    {
        [, $visitorKey] = $this->visitorIdentity();

        HubPostRating::query()
            ->where('hub_post_id', $this->post->id)
            ->where('visitor_key', $visitorKey)
            ->delete();

        $this->ratingNotice = null;
    }

    public function recordShare(string $channel = 'copy'): void
    {
        if (! in_array($channel, ['copy', 'native', 'whatsapp', 'linkedin', 'x', 'facebook'], true)) {
            $channel = 'copy';
        }

        HubPost::query()->whereKey($this->post->id)->increment('shares_count');
        $this->post->shares_count = (int) HubPost::query()->whereKey($this->post->id)->value('shares_count');

        $this->shareNotice = $channel === 'copy'
            ? 'Link copied to clipboard!'
            : 'Thanks for sharing this article!';
    }

    protected function resolveOrCreateVisitorToken(): string
    {
        $token = (string) (request()->cookie('hub_visitor') ?: session('hub_visitor_token', ''));

        if (! preg_match('/^[a-zA-Z0-9-]{8,64}$/', $token)) {
            $token = (string) Str::uuid();
        }

        session(['hub_visitor_token' => $token]);
        Cookie::queue(cookie('hub_visitor', $token, 60 * 24 * 365));

        return $token;
    }

    /**
     * @return array{0: ?int, 1: string}
     */
    protected function visitorIdentity(): array
    {
        $userId = Auth::id();
        if ($userId) {
            return [(int) $userId, 'u:' . $userId];
        }

        if ($this->visitorToken === '') {
            $this->visitorToken = $this->resolveOrCreateVisitorToken();
        }

        return [null, 'g:' . $this->visitorToken];
    }

    /**
     * Inject deterministic heading anchors into rendered article HTML and build the full section outline.
     *
     * @return array{0: string, 1: array<int, array{id: string, label: string, level: int}>}
     */
    protected function extractSectionsAndInjectAnchors(string $html): array
    {
        $sections = [];
        $usedIds = [];

        if (filled($this->post->excerpt)) {
            $sections[] = [
                'id' => 'sec-overview',
                'label' => 'Overview',
                'level' => 2,
            ];
            $usedIds['sec-overview'] = true;
        }

        if (filled($this->post->code_snippet)) {
            $sections[] = [
                'id' => 'sec-code',
                'label' => 'Code Snippet',
                'level' => 2,
            ];
            $usedIds['sec-code'] = true;
        }

        if ($html !== '') {
            $html = preg_replace_callback(
                '/<(h[1-4])(\b[^>]*)>(.*?)<\/\1>/is',
                function (array $matches) use (&$sections, &$usedIds): string {
                    $tag = strtolower($matches[1]);
                    $attrs = $matches[2];
                    $inner = $matches[3];
                    $level = (int) substr($tag, 1);
                    $label = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $label = (string) preg_replace('/\s+/', ' ', $label);

                    if ($label === '') {
                        return $matches[0];
                    }

                    $id = null;
                    if (preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
                        $id = $idMatch[1];
                    } else {
                        $baseSlug = Str::slug(Str::limit($label, 60, '')) ?: 'section';
                        $candidate = 'sec-' . $baseSlug;
                        $suffix = 2;
                        while (isset($usedIds[$candidate])) {
                            $candidate = 'sec-' . $baseSlug . '-' . $suffix++;
                        }
                        $id = $candidate;
                        $attrs = ' id="' . e($id) . '"' . $attrs;
                    }

                    $usedIds[$id] = true;

                    if (! preg_match('/\bdata-hub-section\s*=/i', $attrs)) {
                        $attrs .= ' data-hub-section="1"';
                    }

                    $sections[] = [
                        'id' => $id,
                        'label' => $label,
                        'level' => $level,
                    ];

                    return "<{$tag}{$attrs}>{$inner}</{$tag}>";
                },
                $html,
            ) ?? $html;
        }

        $extra = is_array($this->post->extra) ? $this->post->extra : [];
        if (filled($extra['quote_text'] ?? null)) {
            $sections[] = [
                'id' => 'sec-quote',
                'label' => 'Featured Quote',
                'level' => 2,
            ];
        }

        if ($this->post->media && $this->post->media->isNotEmpty()) {
            $sections[] = [
                'id' => 'sec-resources',
                'label' => 'Media & Resources',
                'level' => 2,
            ];
        }

        if ($this->post->type === 'opportunity') {
            $sections[] = [
                'id' => 'sec-apply',
                'label' => 'How to Apply',
                'level' => 2,
            ];
        }

        $sections[] = [
            'id' => 'sec-engage',
            'label' => 'React, Share & Rate',
            'level' => 2,
        ];

        $sections[] = [
            'id' => 'sec-comments',
            'label' => 'Conversation',
            'level' => 2,
        ];

        return [$html, $sections];
    }

    public function render(): View
    {
        $relatedPosts = HubPost::query()
            ->published()
            ->whereKeyNot($this->post->id)
            ->latest()
            ->limit(3)
            ->get();

        $postUrl = route('hub.show', ['post' => $this->post->slug]);
        $postDescription = $this->post->excerpt ?: Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($this->post->content ?? '')))), 155);
        $kType = '@' . 'type';

        $extra = is_array($this->post->extra) ? $this->post->extra : [];
        $codeLanguage = trim((string) ($extra['code_language'] ?? 'auto')) ?: 'auto';
        $quoteText = trim((string) ($extra['quote_text'] ?? ''));
        $quoteAuthor = trim((string) ($extra['quote_author'] ?? ''));

        [, $visitorKey] = $this->visitorIdentity();

        $reactionCounts = HubPostReaction::query()
            ->where('hub_post_id', $this->post->id)
            ->selectRaw('reaction, COUNT(*) as total')
            ->groupBy('reaction')
            ->pluck('total', 'reaction')
            ->map(fn ($count): int => (int) $count)
            ->toArray();

        $totalReactions = array_sum($reactionCounts);

        $myReaction = HubPostReaction::query()
            ->where('hub_post_id', $this->post->id)
            ->where('visitor_key', $visitorKey)
            ->value('reaction');

        $ratingAggregate = HubPostRating::query()
            ->where('hub_post_id', $this->post->id)
            ->selectRaw('COUNT(*) as ratings_count, COALESCE(AVG(rating), 0) as average_rating')
            ->first();

        $ratingsCount = (int) ($ratingAggregate->ratings_count ?? 0);
        $averageRating = $ratingsCount > 0 ? round((float) ($ratingAggregate->average_rating ?? 0), 1) : 0.0;

        $myRating = HubPostRating::query()
            ->where('hub_post_id', $this->post->id)
            ->where('visitor_key', $visitorKey)
            ->value('rating');

        return view('livewire.public.hub-show', [
            'post' => $this->post,
            'renderedContent' => $this->renderedContent,
            'sections' => $this->sections,
            'codeLanguage' => $codeLanguage,
            'quoteText' => $quoteText,
            'quoteAuthor' => $quoteAuthor,
            'relatedPosts' => $relatedPosts,
            'postUrl' => $postUrl,
            'reactionOptions' => HubPostReaction::REACTIONS,
            'reactionCounts' => $reactionCounts,
            'totalReactions' => $totalReactions,
            'myReaction' => $myReaction,
            'ratingsCount' => $ratingsCount,
            'averageRating' => $averageRating,
            'myRating' => $myRating ? (int) $myRating : null,
            'sharesCount' => (int) ($this->post->shares_count ?? 0),
            'opportunityExtra' => $extra,
            'applicationMode' => $this->post->effectiveApplicationMode(),
            'formFields' => $this->post->normalizedFormFields(),
            'documentRequests' => $this->post->normalizedDocumentRequests(),
            'isOpportunityExpired' => $this->post->isOpportunityExpired(),
        ])->layout('layouts.public', [
            'title' => $this->post->title,
            'description' => $postDescription,
            'url' => $postUrl,
            'type' => 'article',
            'breadcrumbs' => [
                ['name' => 'Knowledge Hub', 'url' => route('hub.index')],
                ['name' => $this->post->title, 'url' => $postUrl],
            ],
            'schema' => [
                $kType => 'BlogPosting',
                'headline' => $this->post->title,
                'description' => $postDescription,
                'url' => $postUrl,
                'datePublished' => ($this->post->published_at ?? $this->post->created_at)?->toIso8601String(),
                'dateModified' => ($this->post->updated_at ?? $this->post->created_at)?->toIso8601String(),
                'author' => [
                    $kType => 'Person',
                    'name' => $this->post->author?->name ?? 'Thinker HUB',
                ],
                'publisher' => [
                    $kType => 'EducationalOrganization',
                    'name' => 'think.er HUB',
                    'logo' => [
                        $kType => 'ImageObject',
                        'url' => asset('images/logos/green.png'),
                    ],
                ],
            ],
        ]);
    }
}
