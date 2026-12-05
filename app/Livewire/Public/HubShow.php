<?php

namespace App\Livewire\Public;

use App\Filament\RichEditor\Blocks\HubVideoBlock;
use App\Models\HubPost;
use App\Models\HubPostRating;
use App\Models\HubPostReaction;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Livewire\Component;

class HubShow extends Component
{
    public HubPost $post;

    public string $renderedContent = '';

    /**
     * @var array<int, array{id: string, label: string, level: int}>
     */
    public array $sections = [];

    public string $visitorToken = '';

    public ?string $shareNotice = null;

    public ?string $ratingNotice = null;

    public function mount(HubPost $post): void
    {
        if (! app()->runningInConsole()) {
            @set_time_limit(60);
        }

        if (! $post->is_published) {
            abort(404);
        }

        $this->post = $post->load(['author:id,name,profile_photo_path', 'media']);

        $this->visitorToken = $this->resolveOrCreateVisitorToken();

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

        $sections[] = [
            'id' => 'sec-engage',
            'label' => 'React, Share & Rate',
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
