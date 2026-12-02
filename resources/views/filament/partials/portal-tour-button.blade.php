@php
    $tourBtnIconColor = filament()->getCurrentPanel()?->getId() === 'student'
        ? 'text-[#7c3aed] dark:text-purple-400'
        : 'text-teal-600 dark:text-teal-400';
@endphp
<button
    type="button"
    onclick="window.startPortalTour && window.startPortalTour(true)"
    class="portal-tour-trigger-btn hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white hover:bg-purple-50/70 dark:bg-gray-800/80 dark:hover:bg-gray-700/80 text-gray-700 dark:text-gray-200 border border-gray-200/80 dark:border-gray-700/80 text-xs font-semibold transition cursor-pointer mr-2 shadow-2xs"
    title="Take Portal Tour"
    aria-label="Take Portal Tour"
>
    <!-- Compass / Guide Heroicon (SVG Only, Zero Emojis) -->
    <svg class="w-4 h-4 {{ $tourBtnIconColor }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
    </svg>
    <span class="hidden md:inline">Tour</span>
</button>

