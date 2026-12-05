<?php

namespace App\Livewire\Public;

use App\Filament\RichEditor\Blocks\HubVideoBlock;
use App\Models\HubPost;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;

class HubShow extends Component
{
    public HubPost $post;

    public function mount(HubPost $post): void
    {
        if (! $post->is_published) {
            abort(404);
        }

        $this->post = $post->load(['author:id,name,profile_photo_path', 'media']);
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

        $renderedContent = '';
        if (filled($this->post->content)) {
            try {
                $renderedContent = RichContentRenderer::make($this->post->content)
                    ->customBlocks([HubVideoBlock::class])
                    ->toHtml();
            } catch (\Throwable) {
                $renderedContent = (string) $this->post->content;
            }
        }

        $extra = is_array($this->post->extra) ? $this->post->extra : [];
        $codeLanguage = trim((string) ($extra['code_language'] ?? 'auto')) ?: 'auto';
        $quoteText = trim((string) ($extra['quote_text'] ?? ''));
        $quoteAuthor = trim((string) ($extra['quote_author'] ?? ''));

        return view('livewire.public.hub-show', [
            'post' => $this->post,
            'renderedContent' => $renderedContent,
            'codeLanguage' => $codeLanguage,
            'quoteText' => $quoteText,
            'quoteAuthor' => $quoteAuthor,
            'relatedPosts' => $relatedPosts,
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
                    'name' => $this->post->author?->name ?? 'think.er HUB',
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
