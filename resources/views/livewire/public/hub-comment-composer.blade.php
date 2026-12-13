<div
    class="relative"
    x-data="{ open: false }"
    @open-hub-comment.window="open = true; openPopover = null; $nextTick(() => $refs.body?.focus())"
    @hub-comment-closed.window="open = false"
    @hub-comment-posted.window="
        open = false;
        setTimeout(() => {
            const el = document.getElementById('hub-comment-' + $event.detail.commentId);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el.classList.add('hub-comment-flash');
                setTimeout(() => el.classList.remove('hub-comment-flash'), 2200);
            } else {
                document.getElementById('sec-comments')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }, 450);
    "
    @keydown.escape.window="open = false"
>
    @php $viewer = auth()->user(); @endphp

    <button
        type="button"
        @click="openPopover = null; open = true; $nextTick(() => $refs.body?.focus())"
        data-engage-trigger="comment"
        title="Comment on this article"
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 sm:px-3.5 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition cursor-pointer"
    >
        <svg class="w-[18px] h-[18px] text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6 2.6-2.6A2 2 0 0 1 8 17h10a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v14z"/>
        </svg>
        <span class="text-xs font-bold tabular-nums" data-comment-count="bar">{{ number_format($this->count) }}</span>
    </button>

    @teleport('body')
        <div
            x-show="open"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-[70] flex items-end sm:items-center justify-center bg-slate-900/40 px-0 sm:px-4"
            @click.self="open = false"
            role="dialog"
            aria-modal="true"
            aria-labelledby="hub-comment-title"
        >
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-6 opacity-0 sm:translate-y-2"
                x-transition:enter-end="translate-y-0 opacity-100"
                class="w-full sm:max-w-md rounded-t-3xl sm:rounded-2xl bg-white shadow-2xl p-4 sm:p-5 pb-[max(1rem,env(safe-area-inset-bottom))]"
            >
                <div class="mx-auto mb-3 h-1 w-10 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>

                <div class="flex items-center justify-between gap-3 mb-3">
                    <h3 id="hub-comment-title" class="text-sm font-bold text-slate-900">Add a comment</h3>
                    <button type="button" @click="open = false" class="inline-flex h-8 w-8 items-center justify-center rounded-full text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer" aria-label="Close">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form wire:submit="submit" novalidate class="space-y-2.5">
                    @guest
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <input type="text" wire:model="guestName" placeholder="Your name" maxlength="80" autocomplete="name" aria-label="Your name"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm outline-none focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15">
                                @error('guestName') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="email" wire:model="guestEmail" placeholder="Email (private)" maxlength="190" autocomplete="email" aria-label="Email, never shown"
                                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-sm outline-none focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15">
                                @error('guestEmail') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endguest

                    <div class="hidden" aria-hidden="true">
                        <label>Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div>
                        <textarea x-ref="body" wire:model="body" rows="4" maxlength="2000" placeholder="Share your thoughts…" aria-label="Your comment"
                            class="w-full resize-none rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 text-[0.95rem] leading-relaxed text-slate-800 outline-none focus:border-[#6d28d9] focus:bg-white focus:ring-2 focus:ring-[#6d28d9]/15"></textarea>
                        @error('body') <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-between gap-3 pt-1">
                        <p class="min-w-0 truncate text-[11px] text-slate-400">
                            @auth
                                As <span class="font-semibold text-slate-600">{{ $viewer->name }}</span>
                            @else
                                Your email is never shown.
                            @endauth
                        </p>
                        <button type="submit" wire:loading.attr="disabled" wire:target="submit"
                            class="shrink-0 inline-flex items-center gap-1.5 rounded-full bg-[#6d28d9] px-5 py-2 text-xs font-bold text-white hover:bg-[#5b21b6] disabled:opacity-60 transition cursor-pointer">
                            <span wire:loading.remove wire:target="submit">Post</span>
                            <span wire:loading wire:target="submit">Posting…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endteleport
</div>
