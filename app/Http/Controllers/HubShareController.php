<?php

namespace App\Http\Controllers;

use App\Models\HubPost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Records a share of a public hub post.
 *
 * Called with navigator.sendBeacon so the count survives the visitor leaving
 * the page (opening WhatsApp / LinkedIn / X / Facebook or the native share sheet).
 */
class HubShareController extends Controller
{
    public const CHANNELS = ['copy', 'native', 'whatsapp', 'linkedin', 'x', 'facebook'];

    public function __invoke(Request $request, HubPost $post): JsonResponse
    {
        abort_unless($post->is_published, 404);

        $channel = (string) $request->input('channel', 'copy');
        if (! in_array($channel, self::CHANNELS, true)) {
            $channel = 'copy';
        }

        HubPost::query()->whereKey($post->id)->increment('shares_count');

        return response()->json([
            'channel' => $channel,
            'shares_count' => (int) HubPost::query()->whereKey($post->id)->value('shares_count'),
        ]);
    }
}
