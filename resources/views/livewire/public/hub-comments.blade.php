<section id="sec-comments" data-hub-section="1" class="hub-conversation mt-10">
    @php
        $viewer = auth()->user();
        $liked = $this->likedIds;
        $comments = $this->comments;
    @endphp

    <div class="flex items-center justify-between gap-3 mb-3">
        <h3 class="text-base sm:text-lg font-bold text-slate-900">
            Conversation
            <span class="ml-1 text-sm font-semibold text-slate-400">({{ $this->totalCount }})</span>
        </h3>
        @if ($comments->isNotEmpty())
            <span class="text-[11px] font-semibold text-slate-400">
                <i class="fa-solid fa-fire-flame-curved mr-1 text-amber-400"></i>Most engaged first
            </span>
        @endif
    </div>

    @if ($comments->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center">
            <p class="text-sm text-slate-500">No comments yet.</p>
            <button type="button" x-data @click="$dispatch('open-hub-comment')"
                class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold text-[#6d28d9] hover:underline cursor-pointer">
                <i class="fa-regular fa-comment"></i> Start the conversation
            </button>
        </div>
    @else
        <div class="hub-conversation-scroll max-h-[30rem] sm:max-h-[34rem] overflow-y-auto overscroll-contain rounded-2xl border border-slate-200/80 bg-white divide-y divide-slate-100">
            @foreach ($comments as $comment)
                @php
                    $isTop = $loop->first && $comment->id !== $pinnedId && ($comment->likes_count + $comment->replies_count) > 0;
                    $isMine = $comment->id === $pinnedId;
                    $isLiked = isset($liked[$comment->id]);
                @endphp
                <article id="hub-comment-{{ $comment->id }}" wire:key="hub-comment-{{ $comment->id }}" class="px-4 py-3.5 transition-colors {{ $isMine ? 'bg-purple-50/50' : '' }}">
                    <div class="flex gap-3">
                        <div class="h-8 w-8 shrink-0 rounded-full flex items-center justify-center text-xs font-bold {{ $comment->isGuest() ? 'bg-slate-200 text-slate-600' : 'bg-[#6d28d9] text-white' }}">
                            {{ strtoupper(mb_substr($comment->author_name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                <span class="text-[13px] font-bold text-slate-900">{{ $comment->author_name }}</span>
                                @if ($comment->user_id && $comment->user_id === $authorId)
                                    <span class="rounded-full bg-[#6d28d9]/10 px-1.5 py-px text-[10px] font-bold uppercase tracking-wide text-[#6d28d9]">Author</span>
                                @endif
                                @if ($isTop)
                                    <span class="rounded-full bg-amber-50 px-1.5 py-px text-[10px] font-bold uppercase tracking-wide text-amber-600">Top</span>
                                @elseif ($isMine)
                                    <span class="rounded-full bg-emerald-50 px-1.5 py-px text-[10px] font-bold uppercase tracking-wide text-emerald-600">Just posted</span>
                                @endif
                                <time class="text-[11px] text-slate-400" datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->diffForHumans(short: true) }}</time>
                            </div>

                            <p class="mt-1 text-sm leading-relaxed text-slate-700 whitespace-pre-line break-words">{{ $comment->body }}</p>

                            <div class="mt-2 flex items-center gap-4 text-xs font-semibold">
                                <button type="button" wire:click="toggleLike({{ $comment->id }})"
                                    class="inline-flex items-center gap-1 transition cursor-pointer {{ $isLiked ? 'text-rose-600' : 'text-slate-500 hover:text-rose-600' }}"
                                    aria-pressed="{{ $isLiked ? 'true' : 'false' }}" title="{{ $isLiked ? 'Unlike' : 'Like' }}">
                                    <i class="{{ $isLiked ? 'fa-solid' : 'fa-regular' }} fa-heart"></i>
                                    <span class="tabular-nums">{{ $comment->likes_count ?: 'Like' }}</span>
                                </button>
                                <button type="button" wire:click="startReply({{ $comment->id }})" class="inline-flex items-center gap-1 text-slate-500 hover:text-[#6d28d9] transition cursor-pointer">
                                    <i class="fa-regular fa-comment"></i>
                                    <span class="tabular-nums">{{ $comment->replies_count ?: 'Reply' }}</span>
                                </button>
                                @if ($comment->canBeDeletedBy($viewer))
                                    <button type="button" wire:click="deleteComment({{ $comment->id }})" wire:confirm="Delete this comment and its replies?"
                                        class="ml-auto text-slate-400 hover:text-rose-600 transition cursor-pointer">Delete</button>
                                @endif
                            </div>

                            {{-- Replies --}}
                            @if ($comment->replies->isNotEmpty())
                                <div class="mt-3 space-y-3 border-l-2 border-slate-100 pl-3">
                                    @foreach ($comment->replies as $reply)
                                        @php $replyLiked = isset($liked[$reply->id]); @endphp
                                        <div id="hub-comment-{{ $reply->id }}" wire:key="hub-comment-{{ $reply->id }}" class="flex gap-2.5">
                                            <div class="h-6 w-6 shrink-0 rounded-full flex items-center justify-center text-[10px] font-bold {{ $reply->isGuest() ? 'bg-slate-200 text-slate-600' : 'bg-[#6d28d9] text-white' }}">
                                                {{ strtoupper(mb_substr($reply->author_name, 0, 1)) }}
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-x-2">
                                                    <span class="text-[12.5px] font-bold text-slate-900">{{ $reply->author_name }}</span>
                                                    @if ($reply->user_id && $reply->user_id === $authorId)
                                                        <span class="rounded-full bg-[#6d28d9]/10 px-1.5 py-px text-[10px] font-bold uppercase tracking-wide text-[#6d28d9]">Author</span>
                                                    @endif
                                                    <time class="text-[11px] text-slate-400">{{ $reply->created_at?->diffForHumans(short: true) }}</time>
                                                </div>
                                                <p class="mt-0.5 text-[13.5px] leading-relaxed text-slate-700 whitespace-pre-line break-words">{{ $reply->body }}</p>
                                                <div class="mt-1 flex items-center gap-4 text-[11px] font-semibold">
                                                    <button type="button" wire:click="toggleLike({{ $reply->id }})"
                                                        class="inline-flex items-center gap-1 transition cursor-pointer {{ $replyLiked ? 'text-rose-600' : 'text-slate-500 hover:text-rose-600' }}"
                                                        aria-pressed="{{ $replyLiked ? 'true' : 'false' }}">
                                                        <i class="{{ $replyLiked ? 'fa-solid' : 'fa-regular' }} fa-heart"></i>
                                                        <span class="tabular-nums">{{ $reply->likes_count ?: 'Like' }}</span>
                                                    </button>
                                                    @if ($reply->canBeDeletedBy($viewer))
                                                        <button type="button" wire:click="deleteComment({{ $reply->id }})" wire:confirm="Delete this reply?"
                                                            class="ml-auto text-slate-400 hover:text-rose-600 cursor-pointer">Delete</button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Reply form --}}
                            @if ($replyingTo === $comment->id)
                                <form wire:submit="addReply" class="mt-3 space-y-2" novalidate>
                                    @guest
                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <input type="text" wire:model="guestName" placeholder="Your name" maxlength="80" aria-label="Your name"
                                                    class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-[13px] outline-none focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15">
                                                @error('guestName') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                            </div>
                                            <div>
                                                <input type="email" wire:model="guestEmail" placeholder="Email (private)" maxlength="190" aria-label="Email, never shown"
                                                    class="w-full rounded-lg border border-slate-200 bg-slate-50/70 px-2.5 py-1.5 text-[13px] outline-none focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15">
                                                @error('guestEmail') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                            </div>
                                        </div>
                                    @endguest
                                    <div class="hidden" aria-hidden="true"><input type="text" wire:model="website" tabindex="-1" autocomplete="off"></div>
                                    <div class="flex items-end gap-2">
                                        <textarea wire:model="replyBody" rows="1" maxlength="2000" placeholder="Reply to {{ $comment->author_name }}…" aria-label="Your reply"
                                            x-data x-init="$el.focus()" @input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 160) + 'px'"
                                            class="min-w-0 flex-1 resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-[13.5px] leading-relaxed outline-none focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15"></textarea>
                                        <button type="button" wire:click="cancelReply" class="shrink-0 rounded-full px-2.5 py-2 text-xs font-semibold text-slate-500 hover:bg-slate-100 cursor-pointer">Cancel</button>
                                        <button type="submit" wire:loading.attr="disabled" wire:target="addReply"
                                            class="shrink-0 rounded-full bg-[#6d28d9] px-4 py-2 text-xs font-bold text-white hover:bg-[#5b21b6] disabled:opacity-60 cursor-pointer">Reply</button>
                                    </div>
                                    @error('replyBody') <p class="text-[11px] text-rose-600">{{ $message }}</p> @enderror
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach

            @if ($this->topLevelCount > $comments->count())
                <div class="px-4 py-3 text-center">
                    <button type="button" wire:click="loadMore" class="text-xs font-bold text-[#6d28d9] hover:underline cursor-pointer">
                        <span wire:loading.remove wire:target="loadMore">Show more comments</span>
                        <span wire:loading wire:target="loadMore">Loading…</span>
                    </button>
                </div>
            @endif
        </div>

        <button type="button" x-data @click="$dispatch('open-hub-comment')"
            class="mt-3 inline-flex items-center gap-1.5 text-xs font-bold text-[#6d28d9] hover:underline cursor-pointer">
            <i class="fa-regular fa-comment"></i> Add a comment
        </button>
    @endif
</section>
