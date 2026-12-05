<?php

namespace App\Filament\RichEditor\Blocks;

use App\Models\HubPost;
use App\Support\DocumentResponse;
use App\Support\PublicDiskPath;
use ArrayObject;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Str;

class HubVideoBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'hub-video';
    }

    public static function getLabel(): string
    {
        return 'Video (YouTube or Upload)';
    }

    public static function configureEditorAction(Action $action): Action
    {
        return $action
            ->modalHeading('Insert Video')
            ->modalDescription('Embed a YouTube video or upload a short clip (max 20 MB). Videos automatically play on the public article once a reader scrolls to them.')
            ->schema([
                Radio::make('source')
                    ->label('Video Source')
                    ->options([
                        'youtube' => 'YouTube URL',
                        'upload' => 'Upload Video File (Max 20 MB)',
                    ])
                    ->default('youtube')
                    ->inline()
                    ->live()
                    ->required(),

                TextInput::make('youtube_url')
                    ->label('YouTube Video URL')
                    ->url()
                    ->placeholder('https://www.youtube.com/watch?v=... or https://youtu.be/...')
                    ->visible(fn (Get $get): bool => ($get('source') ?? 'youtube') === 'youtube')
                    ->required(fn (Get $get): bool => ($get('source') ?? 'youtube') === 'youtube'),

                FileUpload::make('video_path')
                    ->label('Video File (MP4, WebM, MOV — Max 20 MB)')
                    ->disk('public')
                    ->directory('hub-videos')
                    ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'])
                    ->maxSize(20480)
                    ->helperText('Maximum upload size: 20 MB. Auto-plays muted when a reader scrolls to this section.')
                    ->visible(fn (Get $get): bool => ($get('source') ?? 'youtube') === 'upload')
                    ->required(fn (Get $get): bool => ($get('source') ?? 'youtube') === 'upload'),

                TextInput::make('caption')
                    ->label('Caption (Optional)')
                    ->placeholder('Brief description displayed beneath the video')
                    ->maxLength(255),
            ]);
    }

    public static function getPreviewLabel(array $config): string
    {
        $source = (string) ($config['source'] ?? 'youtube');
        $caption = trim((string) ($config['caption'] ?? ''));

        if ($caption !== '') {
            return 'Video: ' . $caption;
        }

        return $source === 'upload' ? 'Uploaded Video (Autoplay on scroll)' : 'YouTube Video (Autoplay on scroll)';
    }

    public static function toPreviewHtml(array $config): string
    {
        $source = (string) ($config['source'] ?? 'youtube');
        $caption = e(trim((string) ($config['caption'] ?? '')));

        if ($source === 'youtube') {
            $url = (string) ($config['youtube_url'] ?? '');
            $ytId = HubPost::extractYoutubeId($url);
            $detail = $ytId ? "YouTube ID: {$ytId}" : e($url ?: 'No URL provided');
            $badge = 'YouTube';
        } else {
            $path = is_array($config['video_path'] ?? null)
                ? (string) (array_values($config['video_path'])[0] ?? '')
                : (string) ($config['video_path'] ?? '');
            $detail = e(basename($path) ?: 'Uploaded clip');
            $badge = 'Uploaded Video (≤20 MB)';
        }

        $captionHtml = $caption !== ''
            ? "<p style=\"margin:4px 0 0;font-size:12px;color:#64748b;\">{$caption}</p>"
            : '';

        return <<<HTML
<div style="display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:12px;border:1px solid #cbd5e1;background:#0f172a;color:#f8fafc;">
    <div style="width:40px;height:40px;border-radius:10px;background:#7c3aed;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;flex-shrink:0;">&#9654;</div>
    <div style="min-width:0;flex:1;">
        <div style="font-size:12px;font-weight:700;color:#c4b5fd;">{$badge} &middot; Autoplays on scroll</div>
        <div style="font-size:13px;font-weight:600;color:#ffffff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{$detail}</div>
        {$captionHtml}
    </div>
</div>
HTML;
    }

    /**
     * Render RichEditor content while preserving trusted Hub video embeds past HTML sanitization.
     */
    public static function renderRichContent(mixed $content): string
    {
        if (blank($content)) {
            return '';
        }

        $capturedBlocks = new ArrayObject();

        $rendered = RichContentRenderer::make($content)
            ->fileAttachmentsDisk('public')
            ->customBlocks([
                static::class => ['capture_into' => $capturedBlocks],
            ])
            ->toHtml();

        foreach ($capturedBlocks as $token => $videoHtml) {
            $rendered = str_replace(
                ["<p>{$token}</p>", $token],
                $videoHtml,
                $rendered,
            );
        }

        return $rendered;
    }

    public static function toHtml(array $config, array $data): string
    {
        $html = static::renderVideoHtml($config);

        if ($html === '') {
            return '';
        }

        $captureInto = $data['capture_into'] ?? null;
        if ($captureInto instanceof ArrayObject) {
            $token = 'HUBVIDEOBLOCKTOKEN' . $captureInto->count() . Str::upper(Str::random(10)) . 'ENDTOKEN';
            $captureInto[$token] = $html;

            return "<p>{$token}</p>";
        }

        return $html;
    }

    protected static function renderVideoHtml(array $config): string
    {
        $source = (string) ($config['source'] ?? 'youtube');
        $caption = trim((string) ($config['caption'] ?? ''));
        $captionHtml = $caption !== ''
            ? '<figcaption class="px-4 py-2.5 text-xs text-slate-500 bg-slate-50 border-t border-slate-200">' . e($caption) . '</figcaption>'
            : '';

        if ($source === 'youtube') {
            $ytId = HubPost::extractYoutubeId((string) ($config['youtube_url'] ?? ''));
            if (! $ytId) {
                return '';
            }

            $playerId = 'hub-yt-' . $ytId . '-' . Str::lower(Str::random(6));
            $src = e("https://www.youtube-nocookie.com/embed/{$ytId}?enablejsapi=1&rel=0&mute=1&playsinline=1");

            return <<<HTML
<figure class="hub-scroll-video my-8 rounded-2xl overflow-hidden border border-slate-200 bg-black shadow-sm" data-hub-video="youtube">
    <div class="relative aspect-video w-full bg-black">
        <iframe
            id="{$playerId}"
            data-hub-youtube="1"
            src="{$src}"
            title="Embedded YouTube Video"
            class="w-full h-full border-0"
            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
            allowfullscreen
        ></iframe>
    </div>
    {$captionHtml}
</figure>
HTML;
        }

        $rawPath = is_array($config['video_path'] ?? null)
            ? (string) (array_values($config['video_path'])[0] ?? '')
            : (string) ($config['video_path'] ?? '');

        $normalized = PublicDiskPath::normalize($rawPath);
        if (! $normalized) {
            return '';
        }

        $videoUrl = str_starts_with($normalized, 'hub-videos/')
            ? '/hub-media/' . implode('/', array_map('rawurlencode', explode('/', $normalized)))
            : PublicDiskPath::url($normalized);

        if (! $videoUrl) {
            return '';
        }

        $safeUrl = e($videoUrl);
        $mimeType = DocumentResponse::detectMimeType($normalized, '');
        $sourceTag = str_starts_with($mimeType, 'video/')
            ? '<source src="' . $safeUrl . '" type="' . e($mimeType) . '">'
            : '';

        return <<<HTML
<figure class="hub-scroll-video my-8 rounded-2xl overflow-hidden border border-slate-200 bg-black shadow-sm" data-hub-video="upload">
    <div class="relative aspect-video w-full bg-black">
        <video
            data-hub-scroll-video="1"
            src="{$safeUrl}"
            controls
            muted
            playsinline
            preload="auto"
            class="w-full h-full object-contain bg-black"
        >{$sourceTag}</video>
    </div>
    {$captionHtml}
</figure>
HTML;
    }
}
