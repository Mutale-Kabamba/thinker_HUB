<div class="hub-top-bar-group" style="display: flex; align-items: center; gap: 0.6rem;">
    @include('filament.partials.workspace-badge', ['position' => 'topbar'])

    @if (! empty($action))
        <form
            method="GET"
            action="{{ $action }}"
            class="hub-top-search-form relative flex items-center"
            x-data="{ q: @js((string) request('q', '')) }"
            @keydown.window="if ((($event.metaKey || $event.ctrlKey) && $event.key.toLowerCase() === 'k') || ($event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && !document.activeElement?.isContentEditable)) { $event.preventDefault(); $refs.topSearchInput?.focus(); $refs.topSearchInput?.select(); }"
        >
            <x-heroicon-o-magnifying-glass class="w-4 h-4 text-slate-400 pointer-events-none absolute left-3" />
            <input
                x-ref="topSearchInput"
                x-model="q"
                type="text"
                name="q"
                value="{{ request('q') }}"
                placeholder="Quick search... (/)"
                class="hub-top-search !pl-8 !pr-14"
                autocomplete="off"
            >
            <button
                type="button"
                x-show="q.length > 0"
                x-cloak
                @click="q = ''; $refs.topSearchInput?.focus()"
                aria-label="Clear search"
                class="absolute right-8 inline-flex items-center justify-center w-5 h-5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-purple-100/70 transition cursor-pointer"
            >
                <x-heroicon-o-x-mark class="w-3.5 h-3.5" />
            </button>
            <kbd class="hidden lg:inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold text-slate-400 bg-white/90 dark:bg-[#2a2447] dark:text-purple-200 border border-purple-200/80 dark:border-purple-800 rounded-md pointer-events-none absolute right-2">/</kbd>
        </form>
    @endif
</div>
