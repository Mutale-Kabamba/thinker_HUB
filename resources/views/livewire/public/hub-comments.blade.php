<section id="sec-comments" data-hub-section="1" class="hub-comments mt-12 pt-10 border-t border-slate-200">
    @php $viewer = auth()->user(); @endphp

    <div class="flex items-baseline justify-between gap-3 mb-5">
        <h3 class="text-lg sm:text-xl font-bold text-slate-900">
            Comments
            <span class="ml-1 text-sm font-semibold text-slate-400">({{ $this->totalCount }})</span>
        </h3>
    </div>

    {{-- New comment form --}}
    <form wire:submit="addComment" class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-xs" novalidate>
        @guest
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                <div>
                    <label for="hc-name" class="block text-xs font-semibold text-slate-600 mb-1">Name</label>
                    <input id="hc-name" type="text" wire:model="guestName" maxlength="80" autocomplete="name"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-sm text-slate-800 focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15 outline-none transition">
                    @error('guestName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="hc-email" class="block text-xs font-semibold text-slate-600 mb-1">
                        Email <span class="font-normal text-slate-400">(never shown)</span>
                    </label>
                    <input id="hc-email" type="email" wire:model="guestEmail" maxlength="190" autocomplete="email"
                        class="w-full rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2 text-sm text-slate-800 focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15 outline-none transition">
                    @error('guestEmail') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        @endguest

        {{-- Honeypot (hidden from people, tempting to bots) --}}
        <div class="hidden" aria-hidden="true">
            <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
        </div>

        <label for="hc-body" class="sr-only">Your comment</label>
        <textarea id="hc-body" wire:model="body" rows="3" maxlength="2000"
            placeholder="{{ $viewer ? 'Share your thoughts, ' . \Illuminate\Support\Str::before($viewer->name, ' ') . '…' : 'Share your thoughts…' }}"
            class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50/60 px-3 py-2.5 text-sm sm:text-[0.95rem] leading-relaxed text-slate-800 focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15 outline-none transition"></textarea>
        @error('body') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <p class="text-[11px] text-slate-400">
                @auth
                    Commenting as <span class="font-semibold text-slate-600">{{ $viewer->name }}</span>
                @else
                    Be kind and on-topic. <a href="{{ route('login') }}" class="font-semibold text-[#6d28d9] hover:underline">Log in</a> to comment with your profile.
                @endauth
            </p>
            <button type="submit" wire:loading.attr="disabled" wire:target="addComment"
                class="inline-flex items-center gap-2 rounded-full bg-[#6d28d9] px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-[#5b21b6] disabled:opacity-60 transition cursor-pointer">
                <span wire:loading.remove wire:target="addComment"><i class="fa-regular fa-paper-plane mr-1"></i> Post comment</span>
                <span wire:loading wire:target="addComment">Posting…</span>
            </button>
        </div>

        @if ($notice)
            <p class="mt-3 text-xs font-semibold text-emerald-600" role="status">✓ {{ $notice }}</p>
        @endif
    </form>

    {{-- Thread --}}
    <div class="mt-6 space-y-4">
        @forelse ($this->comments as $comment)
            <article wire:key="hub-comment-{{ $comment->id }}" class="flex gap-3">
                <div class="h-9 w-9 shrink-0 rounded-full flex items-center justify-center text-sm font-bold {{ $comment->isGuest() ? 'bg-slate-200 text-slate-600' : 'bg-[#6d28d9] text-white' }}">
                    {{ strtoupper(mb_substr($comment->author_name, 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="rounded-2xl rounded-tl-sm bg-white border border-slate-200/80 px-4 py-3">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                            <span class="text-sm font-bold text-slate-900">{{ $comment->author_name }}</span>
                            @if ($comment->user_id && $comment->user_id === $this->post->author_id)
                                <span class="rounded-full bg-[#6d28d9]/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#6d28d9]">Author</span>
                            @endif
                            <time class="text-[11px] text-slate-400" datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->diffForHumans() }}</time>
                        </div>
                        <p class="mt-1 text-sm sm:text-[0.95rem] leading-relaxed text-slate-700 whitespace-pre-line break-words">{{ $comment->body }}</p>
                    </div>

                    <div class="mt-1.5 flex items-center gap-4 pl-1 text-xs font-semibold">
                        <button type="button" wire:click="startReply({{ $comment->id }})" class="text-slate-500 hover:text-[#6d28d9] transition cursor-pointer">
                            <i class="fa-solid fa-reply mr-1"></i>Reply
                        </button>
                        @if ($comment->canBeDeletedBy($viewer))
                            <button type="button" wire:click="deleteComment({{ $comment->id }})" wire:confirm="Delete this comment and its replies?" class="text-slate-400 hover:text-rose-600 transition cursor-pointer">
                                Delete
                            </button>
                        @endif
                    </div>

                    {{-- Replies --}}
                    @if ($comment->replies->isNotEmpty())
                        <div class="mt-3 space-y-3 border-l-2 border-slate-100 pl-3 sm:pl-4">
                            @foreach ($comment->replies as $reply)
                                <div wire:key="hub-comment-{{ $reply->id }}" class="flex gap-2.5">
                                    <div class="h-7 w-7 shrink-0 rounded-full flex items-center justify-center text-xs font-bold {{ $reply->isGuest() ? 'bg-slate-200 text-slate-600' : 'bg-[#6d28d9] text-white' }}">
                                        {{ strtoupper(mb_substr($reply->author_name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-x-2">
                                            <span class="text-[13px] font-bold text-slate-900">{{ $reply->author_name }}</span>
                                            @if ($reply->user_id && $reply->user_id === $this->post->author_id)
                                                <span class="rounded-full bg-[#6d28d9]/10 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#6d28d9]">Author</span>
                                            @endif
                                            <time class="text-[11px] text-slate-400">{{ $reply->created_at?->diffForHumans() }}</time>
                                            @if ($reply->canBeDeletedBy($viewer))
                                                <button type="button" wire:click="deleteComment({{ $reply->id }})" wire:confirm="Delete this reply?" class="ml-auto text-[11px] font-semibold text-slate-400 hover:text-rose-600 cursor-pointer">Delete</button>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-sm leading-relaxed text-slate-700 whitespace-pre-line break-words">{{ $reply->body }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- Reply form --}}
                    @if ($replyingTo === $comment->id)
                        <form wire:submit="addReply" class="mt-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3" novalidate>
                            @guest
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-2">
                                    <div>
                                        <input type="text" wire:model="guestName" placeholder="Name" maxlength="80" aria-label="Name"
                                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm outline-none focus:border-[#6d28d9] focus:ring-2 focus:ring-[#6d28d9]/15">
                                        @error('guestName') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <input type="email" wire:model="guestEmail" placeholder="Email (never shown)" maxlength="190" aria-label="Email"
                                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm outline-none focus:border-[#6d28d9] focus:ring-2 focus:ring-[#6d28d9]/15">
                                        @error('guestEmail') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            @endguest
                            <textarea wire:model="replyBody" rows="2" maxlength="2000" placeholder="Reply to {{ $comment->author_name }}…" aria-label="Your reply"
                                class="w-full resize-y rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm leading-relaxed outline-none focus:border-[#6d28d9] focus:ring-2 focus:ring-[#6d28d9]/15"></textarea>
                            @error('replyBody') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            <div class="mt-2 flex justify-end gap-2">
                                <button type="button" wire:click="cancelReply" class="rounded-full border border-slate-200 bg-white px-4 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 cursor-pointer">Cancel</button>
                                <button type="submit" wire:loading.attr="disabled" wire:target="addReply" class="rounded-full bg-[#6d28d9] px-4 py-1.5 text-xs font-bold text-white hover:bg-[#5b21b6] disabled:opacity-60 cursor-pointer">Reply</button>
                            </div>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
                No comments yet. Start the conversation!
            </p>
        @endforelse
    </div>

    @if ($this->topLevelCount > $this->comments->count())
        <div class="mt-5 text-center">
            <button type="button" wire:click="loadMore" class="rounded-full border border-slate-200 bg-white px-5 py-2 text-xs font-bold text-slate-700 hover:border-[#6d28d9] hover:text-[#6d28d9] transition cursor-pointer">
                <span wire:loading.remove wire:target="loadMore">Show more comments</span>
                <span wire:loading wire:target="loadMore">Loading…</span>
            </button>
        </div>
    @endif
</section>
