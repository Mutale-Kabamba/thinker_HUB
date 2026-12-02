<x-filament-panels::page :full-height="true">
    <style>
        /* Lock outer page on desktop to prevent whole-window scrolling */
        @media (min-width: 1024px) {
            html, body {
                height: 100vh !important;
                max-height: 100vh !important;
                overflow: hidden !important;
            }
            .fi-layout, .fi-main-ctn {
                height: 100vh !important;
                max-height: 100vh !important;
                overflow: hidden !important;
            }
            .fi-main {
                height: 100% !important;
                max-height: 100% !important;
                overflow: hidden !important;
                display: flex !important;
                flex-direction: column !important;
                padding-top: 0.75rem !important;
                padding-bottom: 0.75rem !important;
            }
            .fi-page {
                height: 100% !important;
                max-height: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
                min-height: 0 !important;
            }
            .fi-page-header-main-ctn {
                height: 100% !important;
                max-height: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
                min-height: 0 !important;
                gap: 0.75rem !important;
            }
            .fi-header {
                flex-shrink: 0 !important;
                margin-bottom: 0 !important;
                padding-bottom: 0 !important;
            }
            .fi-page-main, .fi-page-content {
                flex: 1 1 0% !important;
                min-height: 0 !important;
                height: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
            }
            .ai-screen-grid {
                flex: 1 1 0% !important;
                min-height: 0 !important;
                height: 100% !important;
                max-height: calc(100vh - 8.5rem) !important;
            }
        }

        @media (max-width: 1023px) {
            html, body {
                height: 100dvh !important;
                max-height: 100dvh !important;
                overflow: hidden !important;
            }
            .fi-layout, .fi-main-ctn {
                height: 100dvh !important;
                max-height: 100dvh !important;
                overflow: hidden !important;
            }
            .fi-header {
                display: none !important;
            }
            .fi-page-header-main-ctn {
                gap: 0 !important;
                height: 100% !important;
                max-height: 100% !important;
            }
            .fi-main {
                height: 100% !important;
                max-height: 100% !important;
                padding: 0.35rem 0.5rem max(0.35rem, env(safe-area-inset-bottom, 0.35rem)) !important;
                overflow: hidden !important;
                display: flex !important;
                flex-direction: column !important;
            }
            .fi-page, .fi-page-main, .fi-page-content {
                height: 100% !important;
                max-height: 100% !important;
                flex: 1 1 0% !important;
                min-height: 0 !important;
                display: flex !important;
                flex-direction: column !important;
                overflow: hidden !important;
            }
            .ai-sessions-sidebar {
                display: none !important;
            }
            .ai-screen-grid {
                height: 100% !important;
                max-height: 100% !important;
                flex: 1 1 0% !important;
                min-height: 0 !important;
                display: flex !important;
                flex-direction: column !important;
            }
        }

        .ai-screen-grid {
            height: calc(100vh - 8.5rem);
            max-height: calc(100vh - 8.5rem);
            min-height: 0;
            overflow: hidden;
        }

        .ai-panel-box {
            height: 100%;
            max-height: 100%;
            min-height: 0;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .ai-scroll-area {
            flex: 1 1 0% !important;
            min-height: 0 !important;
            overflow-y: auto !important;
            overscroll-behavior: contain !important;
            -webkit-overflow-scrolling: touch;
        }

        /* Sleek custom scrollbars */
        .ai-scroll-area::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .ai-scroll-area::-webkit-scrollbar-track {
            background: transparent;
        }
        .ai-scroll-area::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.4);
            border-radius: 9999px;
        }
        .ai-scroll-area::-webkit-scrollbar-thumb:hover {
            background: rgba(156, 163, 175, 0.6);
        }

        .ai-markdown-bubble {
            font-size: 0.875rem;
            line-height: 1.6;
            word-break: break-word;
        }
        .ai-markdown-bubble > *:first-child { margin-top: 0 !important; }
        .ai-markdown-bubble > *:last-child { margin-bottom: 0 !important; }
        .ai-markdown-bubble p { margin-top: 0; margin-bottom: 0.65rem; }
        .ai-markdown-bubble strong, .ai-markdown-bubble b { font-weight: 700; color: inherit; }
        .ai-markdown-bubble h1, .ai-markdown-bubble h2, .ai-markdown-bubble h3, .ai-markdown-bubble h4 {
            font-weight: 700; line-height: 1.35; margin-top: 0.85rem; margin-bottom: 0.35rem; color: inherit;
        }
        .ai-markdown-bubble h1 { font-size: 1.15rem; }
        .ai-markdown-bubble h2 { font-size: 1.05rem; }
        .ai-markdown-bubble h3 { font-size: 0.95rem; }
        .ai-markdown-bubble h4 { font-size: 0.875rem; }
        .ai-markdown-bubble ul { list-style-type: disc; margin-left: 1.25rem; margin-top: 0.35rem; margin-bottom: 0.65rem; padding-left: 0; }
        .ai-markdown-bubble ol { list-style-type: decimal; margin-left: 1.25rem; margin-top: 0.35rem; margin-bottom: 0.65rem; padding-left: 0; }
        .ai-markdown-bubble li { margin-top: 0.2rem; margin-bottom: 0.2rem; line-height: 1.5; }
        .ai-markdown-bubble li > ul, .ai-markdown-bubble li > ol { margin-top: 0.15rem; margin-bottom: 0.15rem; margin-left: 1rem; }
        .ai-markdown-bubble code:not(pre code) {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.82em;
            padding: 0.15em 0.4em;
            border-radius: 0.35rem;
            background-color: rgba(15, 23, 42, 0.07);
            color: #6d28d9;
            font-weight: 600;
        }
        .dark .ai-markdown-bubble code:not(pre code) {
            background-color: rgba(255, 255, 255, 0.12);
            color: #c4b5fd;
        }
        .ai-markdown-bubble pre {
            background-color: #0f172a; color: #f8fafc; border-radius: 0.5rem; padding: 0.75rem 0.9rem; overflow-x: auto; font-size: 0.82em; margin: 0.5rem 0;
        }
        .ai-markdown-bubble pre code { background: transparent !important; color: inherit !important; padding: 0 !important; }
        .ai-markdown-bubble blockquote { border-left: 3px solid #7c3aed; padding-left: 0.75rem; margin: 0.5rem 0; font-style: italic; opacity: 0.85; }
        .ai-markdown-bubble a { color: #7c3aed; text-decoration: underline; text-underline-offset: 2px; font-weight: 600; }
        .dark .ai-markdown-bubble a { color: #a78bfa; }
        .ai-markdown-bubble hr { border: 0; border-top: 1px solid rgba(148, 163, 184, 0.3); margin: 0.75rem 0; }

        .ai-user-bubble {
            background-color: #6d28d9 !important;
            color: #ffffff !important;
            border-radius: 1.25rem 1.25rem 0.25rem 1.25rem !important;
            padding: 0.75rem 1rem !important;
            max-width: 82% !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12) !important;
        }
        .ai-user-bubble p {
            color: #ffffff !important;
            margin: 0 !important;
            line-height: 1.5 !important;
            font-size: 0.875rem !important;
        }
        .ai-user-bubble .ai-bubble-time {
            color: rgba(255, 255, 255, 0.8) !important;
            font-size: 10px !important;
            text-align: right !important;
            margin-top: 0.35rem !important;
            display: block !important;
            font-weight: 500 !important;
        }
    </style>

    <div x-data="{ showMobileSessions: false }" class="ai-screen-grid grid grid-cols-1 lg:grid-cols-4 gap-4 lg:gap-6">
        <!-- Left: Conversations Sidebar (Desktop Only) -->
        <div class="ai-sessions-sidebar ai-panel-box hidden lg:flex lg:col-span-1 bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <div class="p-4 pb-3 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center space-x-2">
                    <x-heroicon-o-chat-bubble-left-right class="w-5 h-5 text-purple-600 dark:text-purple-400" />
                    <span class="font-semibold text-sm text-gray-900 dark:text-white">Sessions</span>
                </div>
                <button
                    type="button"
                    wire:click="startNewConversation"
                    class="inline-flex items-center space-x-1 px-2.5 py-1 text-xs font-medium rounded-lg bg-purple-50 dark:bg-purple-950 text-purple-700 dark:text-purple-300 hover:bg-purple-100 dark:hover:bg-purple-900 transition cursor-pointer"
                    title="Start New Study Session"
                >
                    <x-heroicon-o-plus class="w-3.5 h-3.5" />
                    <span>New</span>
                </button>
            </div>

            <!-- Conversations List (Only this scrolls) -->
            <div class="ai-scroll-area p-3 space-y-1.5">
                @forelse ($conversations as $conv)
                    <div
                        wire:key="conv-{{ $conv->id }}"
                        class="group flex items-center justify-between px-3 py-2.5 rounded-xl text-xs transition cursor-pointer {{ $conversationId === $conv->id ? 'bg-purple-500/10 text-purple-700 dark:text-purple-300 font-medium border border-purple-500/30' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}"
                    >
                        <button
                            type="button"
                            wire:click="selectConversation('{{ $conv->id }}')"
                            class="flex-1 text-left truncate mr-2 focus:outline-none cursor-pointer"
                        >
                            <span class="block truncate font-medium">{{ $conv->title ?: 'Study Session' }}</span>
                            <span class="block text-[10px] text-gray-400 mt-0.5">{{ $conv->updated_at->diffForHumans() }}</span>
                        </button>
                        <button
                            type="button"
                            wire:click.stop="deleteConversation('{{ $conv->id }}')"
                            wire:confirm="Are you sure you want to delete this study session?"
                            class="opacity-0 group-hover:opacity-100 p-1 rounded hover:bg-red-50 dark:hover:bg-red-950 text-gray-400 hover:text-red-600 transition cursor-pointer"
                            title="Delete session"
                        >
                            <x-heroicon-o-trash class="w-3.5 h-3.5" />
                        </button>
                    </div>
                @empty
                    <div class="text-center py-8 text-gray-400 text-xs">
                        <x-heroicon-o-chat-bubble-bottom-center-text class="w-8 h-8 mx-auto text-gray-300 dark:text-gray-700 mb-2" />
                        <p>No past study sessions</p>
                        <p class="text-[10px] text-gray-400 mt-1">Start a new thread below</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Mobile Sessions Drawer Modal (Toggled via header button on mobile) -->
        <div
            x-show="showMobileSessions"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-3 scale-95"
            class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs lg:hidden"
            x-on:click.self="showMobileSessions = false"
        >
            <div class="w-full max-w-sm max-h-[80vh] bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-2xl flex flex-col overflow-hidden">
                <div class="p-3.5 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center space-x-2">
                        <x-heroicon-o-chat-bubble-left-right class="w-5 h-5 text-purple-600 dark:text-purple-400" />
                        <span class="font-bold text-sm text-gray-900 dark:text-white">Past Study Sessions</span>
                    </div>
                    <div class="flex items-center space-x-1.5">
                        <button
                            type="button"
                            wire:click="startNewConversation"
                            x-on:click="showMobileSessions = false"
                            class="inline-flex items-center space-x-1 px-2.5 py-1 text-xs font-semibold rounded-lg bg-purple-50 dark:bg-purple-950 text-purple-700 dark:text-purple-300 hover:bg-purple-100 transition cursor-pointer"
                        >
                            <x-heroicon-o-plus class="w-3.5 h-3.5" />
                            <span>New</span>
                        </button>
                        <button
                            type="button"
                            x-on:click="showMobileSessions = false"
                            class="p-1 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition cursor-pointer"
                            aria-label="Close"
                        >
                            <x-heroicon-o-x-mark class="w-5 h-5" />
                        </button>
                    </div>
                </div>

                <div class="overflow-y-auto p-3 space-y-1.5 flex-1">
                    @forelse ($conversations as $conv)
                        <div
                            wire:key="m-conv-{{ $conv->id }}"
                            class="flex items-center justify-between px-3 py-2 rounded-xl text-xs transition cursor-pointer {{ $conversationId === $conv->id ? 'bg-purple-500/10 text-purple-700 dark:text-purple-300 font-semibold border border-purple-500/30' : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}"
                        >
                            <button
                                type="button"
                                wire:click="selectConversation('{{ $conv->id }}')"
                                x-on:click="showMobileSessions = false"
                                class="flex-1 text-left truncate mr-2 focus:outline-none cursor-pointer"
                            >
                                <span class="block truncate font-medium">{{ $conv->title ?: 'Study Session' }}</span>
                                <span class="block text-[10px] text-gray-400 mt-0.5">{{ $conv->updated_at->diffForHumans() }}</span>
                            </button>
                            <button
                                type="button"
                                wire:click.stop="deleteConversation('{{ $conv->id }}')"
                                wire:confirm="Are you sure you want to delete this study session?"
                                class="p-1.5 rounded hover:bg-red-50 dark:hover:bg-red-950 text-gray-400 hover:text-red-600 transition cursor-pointer"
                                title="Delete session"
                            >
                                <x-heroicon-o-trash class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    @empty
                        <div class="text-center py-8 text-gray-400 text-xs">
                            <x-heroicon-o-chat-bubble-bottom-center-text class="w-8 h-8 mx-auto text-gray-300 dark:text-gray-700 mb-2" />
                            <p>No past study sessions</p>
                            <p class="text-[10px] text-gray-400 mt-1">Start a new study session below</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right: Active Chat Area (Full width on mobile, 3 cols on desktop) -->
        <div class="ai-panel-box col-span-1 lg:col-span-3 bg-white dark:bg-gray-900 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-sm">
            <!-- Top Controls (Fixed) -->
            <div class="px-3.5 py-2.5 sm:p-4 bg-gray-50/80 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-800 flex flex-col gap-2 flex-shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center space-x-2 min-w-0">
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-purple-500/10 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                            <x-heroicon-o-sparkles class="w-4 h-4" />
                        </div>
                        <div class="truncate">
                            <h2 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate">AI Study Buddy</h2>
                            <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400">Contextually aware of your enrolled courses, schedule, and quiz reviews</p>
                        </div>
                    </div>

                    <!-- Mobile Sessions Drawer & Unpin Quick Actions -->
                    <div class="flex items-center space-x-1.5 shrink-0">
                        <button
                            type="button"
                            x-on:click="showMobileSessions = true"
                            class="lg:hidden inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-semibold bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-700 shadow-2xs hover:bg-gray-50 transition cursor-pointer"
                            title="View Study Sessions"
                        >
                            <x-heroicon-o-chat-bubble-left-right class="w-3.5 h-3.5 text-purple-600 dark:text-purple-400" />
                            <span>Sessions ({{ $conversations->count() }})</span>
                        </button>

                        <button
                            type="button"
                            wire:click="unpinToFloating"
                            class="lg:hidden inline-flex items-center justify-center p-1.5 rounded-lg bg-white hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 transition cursor-pointer border border-gray-200 dark:border-gray-700 shadow-2xs"
                            title="Unpin to Floating Bot on Dashboard"
                            aria-label="Unpin"
                        >
                            <x-heroicon-o-arrows-pointing-out class="w-3.5 h-3.5 text-purple-600 dark:text-purple-400" />
                        </button>

                        <button
                            type="button"
                            wire:click="unpinToFloating"
                            class="hidden lg:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white hover:bg-gray-100 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 text-xs font-semibold transition cursor-pointer border border-gray-200 dark:border-gray-700 shadow-2xs shrink-0"
                            title="Unpin from full page and switch to floating chat bot on dashboard"
                        >
                            <x-heroicon-o-arrows-pointing-out class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                            <span>Unpin to Floating Bot</span>
                        </button>
                    </div>
                </div>

                <!-- Grounding Notes Select Row (Clean on mobile, compact on desktop) -->
                @if ($materials->isNotEmpty())
                    <div class="flex items-center space-x-1.5 min-w-0 pt-0.5 border-t border-gray-100 dark:border-gray-800/60 lg:border-t-0 lg:pt-0">
                        <label for="material-select" class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 flex items-center space-x-1 shrink-0 font-medium">
                            <x-heroicon-o-paper-clip class="w-3.5 h-3.5 text-purple-600 dark:text-purple-400" />
                            <span class="hidden sm:inline">Grounding Context:</span>
                            <span class="sm:hidden">Context:</span>
                        </label>
                        <select
                            id="material-select"
                            wire:model="selectedMaterialId"
                            class="text-[11px] sm:text-xs rounded-lg border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-white focus:ring-purple-500 focus:border-purple-500 py-1 pl-2 pr-7 truncate flex-1 max-w-full sm:max-w-xs"
                        >
                            <option value="">General Course Context</option>
                            @foreach ($materials as $mat)
                                <option value="{{ $mat->id }}">
                                    [{{ $mat->course?->code ?? 'Course' }}] {{ Str::limit($mat->title, 30) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <!-- Error Banner (Fixed if present) -->
            @if ($errorMessage)
                <div class="px-4 py-2.5 bg-red-50 dark:bg-red-950 border-b border-red-200 dark:border-red-900 text-xs text-red-700 dark:text-red-300 flex items-center justify-between flex-shrink-0">
                    <span>{{ $errorMessage }}</span>
                    <button type="button" wire:click="$set('errorMessage', null)" class="text-red-500 hover:text-red-700">
                        <x-heroicon-o-x-mark class="w-4 h-4" />
                    </button>
                </div>
            @endif

            <!-- Messages Stream (Only this scrolls) -->
            <div
                x-data="{ scrollToBottom() { $el.scrollTop = $el.scrollHeight } }"
                x-init="scrollToBottom()"
                x-on:message-sent.window="$nextTick(() => scrollToBottom())"
                class="ai-scroll-area p-5 space-y-4 bg-gray-50/40 dark:bg-gray-950/20"
            >
                @if ($messages->isEmpty())
                    <div class="max-w-xl mx-auto py-3 sm:py-8 text-center px-1 sm:px-4">
                        <div class="w-10 h-10 sm:w-14 sm:h-14 mx-auto rounded-2xl bg-purple-50 dark:bg-purple-950 text-purple-600 dark:text-purple-400 flex items-center justify-center mb-2 sm:mb-4 border border-purple-200 dark:border-purple-800">
                            <x-heroicon-o-academic-cap class="w-5 h-5 sm:w-7 sm:h-7" />
                        </div>
                        <h3 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">How can I help you study today?</h3>
                        <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-sm mx-auto leading-relaxed">
                            I can quiz you on course concepts, explain quiz mistakes, break down assignments, or check your upcoming schedule.
                        </p>

                        <!-- Quick Starter Chips -->
                        <div class="mt-3 sm:mt-5 flex flex-col sm:flex-row flex-wrap justify-center gap-1.5 sm:gap-2 max-w-lg mx-auto">
                            <button
                                type="button"
                                wire:click="sendMessage('Quiz me on my enrolled course topics')"
                                class="inline-flex items-center space-x-2 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl text-[11px] sm:text-xs bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-purple-500 text-gray-700 dark:text-gray-300 transition shadow-2xs hover:shadow-xs cursor-pointer text-left sm:text-center w-full sm:w-auto"
                            >
                                <x-heroicon-o-question-mark-circle class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-purple-600 dark:text-purple-400 shrink-0" />
                                <span>Quiz me on my enrolled course topics</span>
                            </button>
                            <button
                                type="button"
                                wire:click="sendMessage('Explain my mistakes from my last completed quiz')"
                                class="inline-flex items-center space-x-2 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl text-[11px] sm:text-xs bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-purple-500 text-gray-700 dark:text-gray-300 transition shadow-2xs hover:shadow-xs cursor-pointer text-left sm:text-center w-full sm:w-auto"
                            >
                                <x-heroicon-o-document-magnifying-glass class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-purple-600 dark:text-purple-400 shrink-0" />
                                <span>Explain my mistakes from my last completed quiz</span>
                            </button>
                            <button
                                type="button"
                                wire:click="sendMessage('What classes do I have coming up?')"
                                class="inline-flex items-center space-x-2 px-3 py-1.5 sm:px-3.5 sm:py-2 rounded-xl text-[11px] sm:text-xs bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:border-purple-500 text-gray-700 dark:text-gray-300 transition shadow-2xs hover:shadow-xs cursor-pointer text-left sm:text-center w-full sm:w-auto"
                            >
                                <x-heroicon-o-calendar-days class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-purple-600 dark:text-purple-400 shrink-0" />
                                <span>What classes do I have coming up?</span>
                            </button>
                        </div>
                    </div>
                @else
                    @foreach ($messages as $msg)
                        @if ($msg->role === 'user')
                            <div class="flex justify-end" wire:key="msg-{{ $msg->id }}">
                                <div class="ai-user-bubble">
                                    <p class="whitespace-pre-wrap">{{ $msg->content }}</p>
                                    <span class="ai-bubble-time">{{ $msg->created_at->format('H:i') }}</span>
                                </div>
                            </div>
                        @elseif ($msg->role === 'assistant')
                            <div class="flex justify-start" wire:key="msg-{{ $msg->id }}">
                                <div class="max-w-[85%] rounded-2xl rounded-tl-sm px-4 py-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white shadow-sm">
                                    <div class="flex items-center space-x-1.5 text-xs font-semibold text-purple-700 dark:text-purple-400 mb-2 pb-1.5 border-b border-gray-100 dark:border-gray-700/60">
                                        <x-heroicon-s-sparkles class="w-4 h-4 text-purple-600 dark:text-purple-400" />
                                        <span>Study Buddy</span>
                                    </div>
                                    <div class="ai-markdown-bubble text-gray-800 dark:text-gray-200">
                                        {!! \Illuminate\Support\Str::markdown($msg->content, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                                    </div>
                                    <span class="block text-[10px] text-gray-400 text-left mt-2">{{ $msg->created_at->format('H:i') }}</span>
                                </div>
                            </div>
                        @endif
                    @endforeach
                @endif

                <!-- Loading State Indicator -->
                <div wire:loading wire:target="sendMessage" class="flex justify-start">
                    <div class="rounded-2xl rounded-tl-none px-4 py-2.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 text-xs flex items-center space-x-2 shadow-sm">
                        <x-heroicon-o-arrow-path class="w-4 h-4 animate-spin text-purple-600" />
                        <span>Consulting course notes, schedule, and quiz rubrics...</span>
                    </div>
                </div>
            </div>

            <!-- Input Bar (Fixed at Bottom) -->
            <div class="p-2.5 sm:p-3 safe-pb bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 flex-shrink-0">
                <form wire:submit.prevent="sendMessage" class="flex items-center space-x-2">
                    <input
                        type="text"
                        wire:model="message"
                        wire:loading.attr="disabled"
                        placeholder="Ask Study Buddy a question, request a quiz, or review code..."
                        class="flex-1 px-3.5 sm:px-4 py-2.5 text-base sm:text-sm rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 disabled:opacity-60"
                    />
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="min-w-[48px] min-h-[48px] p-2.5 rounded-xl bg-purple-600 hover:bg-purple-700 disabled:opacity-50 text-white transition flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-purple-500/50 shadow-sm shrink-0 cursor-pointer"
                        title="Send Message"
                        aria-label="Send Message"
                    >
                        <x-heroicon-s-paper-airplane class="w-4 h-4" />
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-filament-panels::page>
