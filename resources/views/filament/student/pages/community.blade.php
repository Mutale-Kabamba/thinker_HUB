<x-filament-panels::page>

    <style>
        .fi-header,
        header.fi-header,
        .fi-page-header {
            display: none !important;
        }
        .fi-main-ctn,
        .fi-page,
        .fi-main {
            padding: 0 !important;
            max-width: 100% !important;
        }
        .hub-shell {
            padding: 0 !important;
            margin: 0 !important;
        }
    </style>

    <div class="w-full min-h-[calc(100dvh-64px)] lg:h-[calc(100dvh-64px)] flex flex-col lg:overflow-hidden bg-[#f9f8fe] dark:bg-[#0f0d1a] text-gray-900 dark:text-gray-100">

        {{-- 1. FIXED TOP HEADER & UNIFIED 4-COLUMN SEGMENTED TAB BAR --}}
        @if (! $selectedRoomId)
            <header class="flex-shrink-0 px-3 sm:px-5 pt-2.5 sm:pt-3.5 pb-2.5 space-y-2.5 bg-white/95 dark:bg-[#171329]/95 backdrop-blur-xs border-b border-purple-100/90 dark:border-[#2a2447] z-20">
                <!-- Header Title & Clean XP Pill -->
                <div class="max-w-5xl mx-auto flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <h1 class="et-serif text-lg sm:text-xl font-bold tracking-tight text-slate-900 dark:text-white leading-tight truncate">Community</h1>
                    </div>
                    <button
                        type="button"
                        wire:click="setTab('leaderboard')"
                        class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 rounded-full bg-purple-50/90 dark:bg-[#211c3a] border border-purple-200/80 dark:border-purple-800/60 text-[11px] sm:text-xs font-semibold text-slate-800 dark:text-purple-100 hover:bg-purple-100/80 dark:hover:bg-[#2a2447] transition cursor-pointer shrink-0 whitespace-nowrap"
                        title="View XP & Badges Leaderboard"
                    >
                        <x-heroicon-s-bolt class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                        <span>{{ number_format($this->myXp['xp'] ?? 0) }} XP</span>
                        <span class="text-purple-300 dark:text-purple-700">&middot;</span>
                        <x-heroicon-s-star class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                        <span>{{ $this->myXp['badge_count'] ?? 0 }} <span class="hidden xs:inline">badges</span></span>
                    </button>
                </div>

                <!-- Unified 4-Column Segmented Control (Clean & Equal on All Screen Sizes) -->
                <div class="grid grid-cols-4 gap-1 p-1 rounded-2xl bg-purple-100/65 dark:bg-[#100d1f] border border-purple-200/60 dark:border-[#2a2447] w-full max-w-2xl mx-auto">
                    @php
                        $isChats = ($tab === 'chats');
                        $isResults = ($tab === 'results' || $tab === 'scores');
                        $isFriends = ($tab === 'friends');
                        $isLeaderboard = ($tab === 'leaderboard' || $tab === 'ranks');
                        $pendingCount = $this->pendingRequests->count();
                    @endphp

                    <button
                        type="button"
                        wire:click="setTab('chats')"
                        class="w-full min-h-[38px] sm:min-h-[40px] flex items-center justify-center gap-1 sm:gap-1.5 px-1.5 sm:px-3 py-1.5 rounded-xl text-[11px] sm:text-xs font-bold transition-all cursor-pointer {{ $isChats ? 'bg-[#7c3aed] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/5' }}"
                        @if($isChats) style="background-color: #7c3aed !important; color: #ffffff !important;" @endif
                    >
                        <x-heroicon-s-chat-bubble-left-right class="w-3.5 h-3.5 shrink-0 {{ $isChats ? 'text-white' : 'text-purple-600 dark:text-purple-400' }}" />
                        <span class="truncate">Chats</span>
                    </button>

                    <button
                        type="button"
                        wire:click="setTab('results')"
                        class="w-full min-h-[38px] sm:min-h-[40px] flex items-center justify-center gap-1 sm:gap-1.5 px-1.5 sm:px-3 py-1.5 rounded-xl text-[11px] sm:text-xs font-bold transition-all cursor-pointer {{ $isResults ? 'bg-[#7c3aed] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/5' }}"
                        @if($isResults) style="background-color: #7c3aed !important; color: #ffffff !important;" @endif
                    >
                        <x-heroicon-s-chart-bar class="w-3.5 h-3.5 shrink-0 {{ $isResults ? 'text-white' : 'text-purple-600 dark:text-purple-400' }}" />
                        <span class="hidden sm:inline truncate">Score Board</span>
                        <span class="sm:hidden truncate">Scores</span>
                    </button>

                    <button
                        type="button"
                        wire:click="setTab('friends')"
                        class="relative w-full min-h-[38px] sm:min-h-[40px] flex items-center justify-center gap-1 sm:gap-1.5 px-1.5 sm:px-3 py-1.5 rounded-xl text-[11px] sm:text-xs font-bold transition-all cursor-pointer {{ $isFriends ? 'bg-[#7c3aed] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/5' }}"
                        @if($isFriends) style="background-color: #7c3aed !important; color: #ffffff !important;" @endif
                    >
                        <x-heroicon-s-user-group class="w-3.5 h-3.5 shrink-0 {{ $isFriends ? 'text-white' : 'text-purple-600 dark:text-purple-400' }}" />
                        <span class="truncate">Friends</span>
                        @if ($pendingCount > 0)
                            <span class="inline-flex items-center justify-center min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[9px] font-extrabold leading-none shrink-0">{{ $pendingCount }}</span>
                        @endif
                    </button>

                    <button
                        type="button"
                        wire:click="setTab('leaderboard')"
                        class="w-full min-h-[38px] sm:min-h-[40px] flex items-center justify-center gap-1 sm:gap-1.5 px-1.5 sm:px-3 py-1.5 rounded-xl text-[11px] sm:text-xs font-bold transition-all cursor-pointer {{ $isLeaderboard ? 'bg-[#7c3aed] text-white shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/5' }}"
                        @if($isLeaderboard) style="background-color: #7c3aed !important; color: #ffffff !important;" @endif
                    >
                        <x-heroicon-s-trophy class="w-3.5 h-3.5 shrink-0 {{ $isLeaderboard ? 'text-white' : 'text-amber-500' }}" />
                        <span class="truncate">Ranks</span>
                    </button>
                </div>
            </header>
        @endif

        {{-- 2. SCROLLABLE TAB CONTENTS (ONLY THIS CONTENT AREA SCROLLS) --}}
        <div class="flex-1 overflow-hidden relative flex flex-col">

            {{-- ===================== TAB 1: CHATS ===================== --}}
            @if ($tab === 'chats')
                @php
                    $allRooms = $this->rooms;
                    $activeRoom = $this->activeRoom;
                @endphp

                @if ($selectedRoomId && $activeRoom)
                    {{-- 1. FULLSCREEN LOCKED CHAT ROOM (ZERO PAGE SCROLLING, WHATSAPP IMMERSIVE) --}}
                    <div class="fixed inset-0 top-0 sm:top-[64px] z-50 flex flex-col bg-[#efeae2] dark:bg-[#0b141a] overflow-hidden text-gray-900 dark:text-gray-100">

                        {{-- FIXED TOP CHAT HEADER --}}
                        <header class="h-14 bg-white dark:bg-[#202c33] px-3 sm:px-4 flex items-center justify-between border-b border-gray-200 dark:border-gray-700/60 flex-shrink-0 z-10 shadow-xs">
                            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                                <button type="button" wire:click="closeRoom" class="p-1.5 -ml-1 text-gray-600 dark:text-gray-300 hover:text-black dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full transition shrink-0" title="Back to chat list">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                    </svg>
                                </button>
                                
                                {{-- Avatar with Online Indicator --}}
                                <div class="relative shrink-0">
                                    @if ($activeRoom->type === 'course')
                                        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#00a884] to-[#008069] text-white font-bold flex items-center justify-center text-sm shadow-xs">
                                            <x-heroicon-s-academic-cap class="w-5 h-5" />
                                        </div>
                                    @else
                                        @php
                                            $otherUser = $activeRoom->members->firstWhere('id', '!=', auth()->id());
                                            $avatar = $otherUser?->getFilamentAvatarUrl();
                                            $initials = strtoupper(substr($activeRoom->displayNameFor(auth()->user()), 0, 2));
                                        @endphp
                                        @if ($avatar)
                                            <img src="{{ $avatar }}" alt="{{ $activeRoom->displayNameFor(auth()->user()) }}" class="w-9 h-9 rounded-full object-cover border border-gray-200 dark:border-gray-700">
                                        @else
                                            <div class="w-9 h-9 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center text-sm shadow-xs">
                                                {{ $initials }}
                                            </div>
                                        @endif
                                    @endif
                                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 border-2 border-white dark:border-[#202c33] rounded-full"></span>
                                </div>

                                {{-- Name & Subtitle --}}
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white truncate leading-tight">
                                        {{ $activeRoom->displayNameFor(auth()->user()) }}
                                    </h3>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">
                                        @if ($activeRoom->type === 'course')
                                            {{ $activeRoom->members->count() }} cohort members
                                        @else
                                            Direct Message
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 text-gray-600 dark:text-gray-300">
                                <button type="button" wire:click="$refresh" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-full transition" title="Refresh messages">
                                    <x-heroicon-o-arrow-path class="w-5 h-5" />
                                </button>
                            </div>
                        </header>

                        {{-- SCROLLABLE MESSAGES STREAM (ONLY THIS SCROLLS) --}}
                        <main 
                            class="flex-1 overflow-y-auto p-2 sm:p-3 space-y-1.5 bg-repeat" 
                            style="background-image: radial-gradient(rgba(0,0,0,0.04) 1px, transparent 0); background-size: 16px 16px;"
                            x-data="{
                                scrollToBottom() {
                                    $el.scrollTop = $el.scrollHeight;
                                }
                            }"
                            x-init="$nextTick(() => scrollToBottom())"
                            x-on:message-sent.window="$nextTick(() => scrollToBottom())"
                        >
                            @if ($this->hasMoreMessages)
                                <div class="text-center my-1">
                                    <button type="button" wire:click="loadMoreMessages" class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 shadow-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                        Load earlier messages
                                    </button>
                                </div>
                            @endif

                            @forelse ($this->messages as $msg)
                                @php
                                    $isMe = $msg->user_id === auth()->id();
                                    $groupedReactions = $msg->getGroupedReactions(auth()->id());
                                    $author = $msg->user;
                                    $authorName = $author ? ($author->first_name ?: $author->name) : 'Participant';
                                    $palette = $author?->chatColorPalette() ?? ['name_color' => '#7c3aed'];
                                @endphp
                                <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }} w-full" wire:key="msg-{{ $msg->id }}">
                                    <div 
                                        class="group relative max-w-[85%] sm:max-w-[70%] rounded-xl px-2.5 py-1 shadow-xs text-xs sm:text-sm {{ 
                                            $isMe 
                                                ? 'bg-[#d9fdd3] dark:bg-[#005c4b] text-gray-900 dark:text-gray-100 rounded-tr-none' 
                                                : 'bg-white dark:bg-[#202c33] text-gray-900 dark:text-gray-100 rounded-tl-none' 
                                        }}"
                                        x-data="{ showMenu: false, copied: false }"
                                    >
                                        {{-- Compact Sender Name (Both Sent & Received) --}}
                                        <div class="flex items-center justify-between gap-2 mb-0.5">
                                            <span class="text-[11px] font-bold leading-none {{ $isMe ? 'text-emerald-800 dark:text-emerald-300' : 'text-purple-600 dark:text-purple-400' }}" style="{{ ! $isMe && isset($palette['name_color']) ? 'color:' . $palette['name_color'] . ';' : '' }}">
                                                {{ $isMe ? 'You' : $authorName }}
                                            </span>
                                        </div>

                                        {{-- Replying to Quote Preview --}}
                                        @if ($msg->replyTo)
                                            @php
                                                $repUser = $msg->replyTo->user;
                                                $repMine = $msg->replyTo->user_id === auth()->id();
                                            @endphp
                                            <div class="p-1 px-1.5 mb-1 rounded bg-black/5 dark:bg-white/10 border-l-2 text-[11px] space-y-0.2" style="border-left-color:#00a884;">
                                                <span class="font-bold text-[#00a884] block leading-tight">
                                                    {{ $repMine ? 'You' : ($repUser?->first_name ?? 'Participant') }}
                                                </span>
                                                <p class="text-gray-600 dark:text-gray-300 truncate leading-tight">
                                                    {{ $msg->replyTo->body ?: 'Attachment' }}
                                                </p>
                                            </div>
                                        @endif

                                        {{-- Attachments & Files --}}
                                        @php
                                            $attachmentsList = $msg->all_attachments;
                                        @endphp
                                        @if (!empty($attachmentsList))
                                            <div class="space-y-1.5 my-1.5">
                                                @foreach ($attachmentsList as $attIndex => $att)
                                                    @php
                                                        $isImage = ($att['type'] ?? '') === 'image' || preg_match('/\.(jpg|jpeg|png|gif|webp|svg)$/i', $att['path'] ?? '');
                                                        $viewUrl = $att['url'] ?? route('file.view', ['type' => 'chat-message', 'id' => $msg->id, 'index' => $attIndex]);
                                                        $downloadUrl = $att['download_url'] ?? route('file.download', ['type' => 'chat-message', 'id' => $msg->id, 'index' => $attIndex]);
                                                        $fileName = $att['name'] ?? basename($att['path'] ?? 'File');
                                                    @endphp
                                                    @if ($isImage)
                                                        <div class="relative group/att rounded-lg overflow-hidden border border-black/10 dark:border-white/10 bg-black/5 dark:bg-black/20">
                                                            <a href="{{ $viewUrl }}" target="_blank" class="block">
                                                                <img src="{{ $viewUrl }}" alt="{{ $fileName }}" class="max-h-56 w-full object-cover rounded-lg">
                                                            </a>
                                                            <div class="absolute bottom-1.5 right-1.5 flex items-center gap-1">
                                                                <a href="{{ $downloadUrl }}" download="{{ $fileName }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-black/70 hover:bg-black/90 text-white text-[10px] font-semibold backdrop-blur-xs transition shadow-xs" title="Download {{ $fileName }}">
                                                                    <x-heroicon-s-arrow-down-tray class="w-3 h-3" />
                                                                    <span>Download</span>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <div class="p-2 rounded-lg bg-black/5 dark:bg-black/20 flex items-center justify-between gap-2 text-xs border border-black/5 dark:border-white/5">
                                                            <a href="{{ $viewUrl }}" target="_blank" class="flex items-center gap-1.5 min-w-0 flex-1 hover:underline text-gray-700 dark:text-gray-200" title="View {{ $fileName }}">
                                                                <span class="text-sm shrink-0">📄</span>
                                                                <span class="truncate font-medium text-[12px]">{{ $fileName }}</span>
                                                            </a>
                                                            <div class="flex items-center gap-1 shrink-0">
                                                                <a href="{{ $viewUrl }}" target="_blank" class="p-1 rounded text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200" title="View file">
                                                                    <x-heroicon-m-eye class="w-3.5 h-3.5" />
                                                                </a>
                                                                <a href="{{ $downloadUrl }}" download="{{ $fileName }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold transition" title="Download {{ $fileName }}">
                                                                    <x-heroicon-s-arrow-down-tray class="w-3.5 h-3.5" />
                                                                    <span>Download</span>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif

                                        {{-- Message Body Text with Tight Leading --}}
                                        @if ($msg->body)
                                            <p class="leading-snug text-gray-800 dark:text-gray-100 break-words whitespace-pre-line text-[13px] sm:text-sm">
                                                {{ $msg->body }}
                                            </p>
                                        @endif

                                        {{-- Inline Timestamp & Delivery Checks --}}
                                        <div class="flex items-center justify-end gap-1 mt-0.5 text-[10px] text-gray-500 dark:text-gray-400 select-none leading-none">
                                            <span>{{ $msg->created_at?->format('H:i') }}</span>
                                            @if ($isMe)
                                                <span class="text-sky-500 font-bold text-[10px]" title="Delivered">✓✓</span>
                                            @endif
                                        </div>

                                        {{-- Quick Action Hover Menu --}}
                                        <div class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity flex items-center gap-0.5 bg-white/90 dark:bg-[#111b21]/90 backdrop-blur-md rounded-full px-1 py-0.5 shadow-xs border border-gray-200 dark:border-gray-700">
                                            <button type="button" wire:click="setReplyTo({{ $msg->id }})" class="text-gray-500 hover:text-gray-800 dark:hover:text-white p-0.5 transition" title="Reply">
                                                <x-heroicon-m-arrow-uturn-left class="w-3 h-3" />
                                            </button>
                                            <button type="button" wire:click="toggleReaction({{ $msg->id }}, '👍')" class="text-gray-500 hover:text-gray-800 dark:hover:text-white p-0.5 transition text-[10px]" title="Like">
                                                👍
                                            </button>
                                            <div class="relative">
                                                <button type="button" @click="showMenu = !showMenu" class="text-gray-500 hover:text-gray-800 dark:hover:text-white p-0.5 transition">
                                                    <x-heroicon-m-chevron-down class="w-3 h-3" />
                                                </button>
                                                <div x-show="showMenu" @click.away="showMenu = false" x-transition class="absolute right-0 top-full mt-1 w-28 bg-white dark:bg-[#202c33] rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 py-0.5 z-30 text-xs">
                                                    <button type="button" wire:click="setReplyTo({{ $msg->id }})" @click="showMenu = false" class="w-full text-left px-2.5 py-1 hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center justify-between text-gray-700 dark:text-gray-200 text-[11px]">
                                                        <span>Reply</span>
                                                        <x-heroicon-m-arrow-uturn-left class="w-3 h-3" />
                                                    </button>
                                                    <button type="button" @click="navigator.clipboard.writeText(@js($msg->body ?? '')); copied = true; setTimeout(() => { copied = false; showMenu = false; }, 900);" class="w-full text-left px-2.5 py-1 hover:bg-gray-100 dark:hover:bg-gray-700 flex items-center justify-between text-gray-700 dark:text-gray-200 text-[11px]">
                                                        <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                                                        <x-heroicon-m-clipboard class="w-3 h-3" />
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Emoji Reactions Row --}}
                                @if (count($groupedReactions) > 0)
                                    <div class="flex flex-wrap gap-1 -mt-0.5 {{ $isMe ? 'justify-end' : 'justify-start' }}">
                                        @foreach ($groupedReactions as $reaction)
                                            <button 
                                                type="button" 
                                                wire:click="toggleReaction({{ $msg->id }}, '{{ $reaction['emoji'] }}')" 
                                                title="{{ implode(', ', $reaction['names']) }}" 
                                                class="inline-flex items-center gap-0.5 px-1.5 py-0.2 rounded-full text-[10px] border transition {{ 
                                                    $reaction['reacted_by_me'] 
                                                        ? 'bg-[#00a884]/15 border-[#00a884] text-[#008069] dark:text-emerald-300 font-bold' 
                                                        : 'bg-white/80 dark:bg-gray-800/80 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300' 
                                                }}"
                                            >
                                                <span>{{ $reaction['emoji'] }}</span>
                                                <span class="text-[9px] font-bold">{{ $reaction['count'] }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            @empty
                                <div class="m-auto text-center p-6 text-gray-400 dark:text-gray-500 text-xs">
                                    <p>No messages yet in this chat. Start the conversation!</p>
                                </div>
                            @endforelse
                        </main>

                        {{-- Replying-To Active Banner --}}
                        @if ($this->replyingToMessage)
                            @php
                                $repUser = $this->replyingToMessage->user;
                                $repMine = $this->replyingToMessage->user_id === auth()->id();
                            @endphp
                            <div class="bg-gray-50 dark:bg-[#202c33] px-3.5 py-2 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between gap-2 shrink-0">
                                <div class="border-l-3 border-[#00a884] pl-2 min-w-0 flex-1">
                                    <span class="text-[11px] font-bold text-[#00a884] block">
                                        Replying to {{ $repMine ? 'yourself' : ($repUser?->first_name ?? 'Participant') }}
                                    </span>
                                    <p class="text-xs text-gray-600 dark:text-gray-300 truncate">
                                        {{ $this->replyingToMessage->body ?: 'Attachment' }}
                                    </p>
                                </div>
                                <button type="button" wire:click="cancelReply" class="text-gray-400 hover:text-rose-500 text-lg leading-none p-1">
                                    &times;
                                </button>
                            </div>
                        @endif

                        {{-- FIXED BOTTOM INPUT BAR --}}
                        <footer class="p-2 sm:p-3 bg-white dark:bg-[#202c33] flex items-center gap-2 flex-shrink-0 border-t border-gray-200 dark:border-gray-700/60 pb-[calc(env(safe-area-inset-bottom,0.75rem)+0.25rem)] z-10">
                            {{-- Attachment Trigger --}}
                            <div class="relative shrink-0" x-data="{ openAttach: false }">
                                <button type="button" @click="openAttach = !openAttach" class="p-2 text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-white rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                                    <x-heroicon-o-paper-clip class="w-5 h-5" />
                                </button>
                                <div x-show="openAttach" @click.away="openAttach = false" x-transition class="absolute bottom-full left-0 mb-2 bg-white dark:bg-[#202c33] rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 p-2 z-20 w-44 space-y-1">
                                    <label class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl cursor-pointer">
                                        <x-heroicon-s-photo class="w-4 h-4 text-emerald-500" />
                                        <span>Photo & Video</span>
                                        <input type="file" wire:model="attachment" accept="image/*,video/*" class="hidden" @change="openAttach = false">
                                    </label>
                                    <label class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl cursor-pointer">
                                        <x-heroicon-s-document-text class="w-4 h-4 text-indigo-500" />
                                        <span>Document</span>
                                        <input type="file" wire:model="attachment" accept=".pdf,.doc,.docx,.zip,.txt" class="hidden" @change="openAttach = false">
                                    </label>
                                </div>
                            </div>

                            {{-- Attachment Preview Chip if Uploaded --}}
                            @if ($attachment)
                                <div class="flex items-center gap-1.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700 rounded-full px-2.5 py-1 text-xs text-emerald-800 dark:text-emerald-300 max-w-[160px] truncate shrink-0">
                                    <span class="truncate">{{ $attachment->getClientOriginalName() }}</span>
                                    <button type="button" wire:click="$set('attachment', null)" class="text-rose-500 font-bold hover:opacity-80">&times;</button>
                                </div>
                            @endif

                            {{-- Message Input Box --}}
                            <input 
                                type="text" 
                                wire:model="messageBody" 
                                wire:keydown.enter="sendMessage" 
                                placeholder="Type a message..." 
                                class="flex-1 bg-gray-100 dark:bg-[#2a3942] border-0 rounded-full px-4 py-2 text-sm text-gray-900 dark:text-white placeholder-gray-500 focus:ring-1 focus:ring-[#00a884] outline-none"
                            >

                            {{-- Circular Emerald Send Button --}}
                            <button 
                                type="button" 
                                wire:click="sendMessage" 
                                wire:loading.attr="disabled"
                                class="w-10 h-10 rounded-full bg-[#00a884] hover:bg-[#008f6f] text-white flex items-center justify-center flex-shrink-0 shadow-xs transition-colors disabled:opacity-50"
                                title="Send message"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                                </svg>
                            </button>
                        </footer>

                    </div>
                @else
                    {{-- 2. COMMUNITY CHAT LIST (FIXED STICKY HEADER, INDEPENDENTLY SCROLLING CONVERSATION LIST) --}}
                    <div class="flex-1 flex flex-col overflow-hidden">

                        <!-- Pinned Subheader & Search & Filter Pills -->
                        <div class="flex-shrink-0 px-3 sm:px-5 py-3 bg-white dark:bg-[#171329] border-b border-purple-100/80 dark:border-[#2a2447]">
                            <div class="max-w-5xl mx-auto space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-8 h-8 rounded-xl bg-purple-100 dark:bg-purple-900/40 text-[#7c3aed] dark:text-purple-300 flex items-center justify-center shrink-0">
                                            <x-heroicon-s-chat-bubble-left-right class="w-4 h-4" />
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-bold text-slate-900 dark:text-white leading-tight truncate">Community Chats</h3>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">Cohort rooms &amp; direct messages</p>
                                        </div>
                                    </div>
                                    <button type="button" wire:click="setTab('friends')" class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full text-xs font-semibold text-[#6d28d9] dark:text-purple-300 bg-purple-50 dark:bg-purple-900/30 hover:bg-purple-100 dark:hover:bg-purple-900/50 border border-purple-200/70 dark:border-purple-800/50 transition shrink-0 cursor-pointer" title="Friends & Directory">
                                        <x-heroicon-o-user-plus class="w-4 h-4" />
                                        <span class="hidden sm:inline">Find Friends</span>
                                    </button>
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                    <!-- Search Field -->
                                    <div class="relative flex-1 min-w-0">
                                        <input
                                            type="search"
                                            wire:model.live.debounce.300ms="chatSearch"
                                            placeholder="Search chats..."
                                            class="w-full h-9 bg-[#f9f8fe] dark:bg-[#211c3a] border border-purple-200/80 dark:border-[#2a2447] rounded-full pl-9 pr-3.5 text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:border-[#7c3aed] focus:ring-2 focus:ring-purple-500/20 outline-none transition"
                                        >
                                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </div>

                                    <!-- Filter Pills -->
                                    <div class="grid grid-cols-3 sm:flex items-center gap-1 p-1 rounded-xl sm:rounded-full bg-purple-100/60 dark:bg-[#100d1f] border border-purple-200/60 dark:border-[#2a2447]">
                                        <button type="button" wire:click="$set('chatFilter', 'all')" class="px-2.5 sm:px-3 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-semibold transition-all cursor-pointer text-center {{ $chatFilter === 'all' ? 'bg-white dark:bg-[#7c3aed] text-[#6d28d9] dark:text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">All</button>
                                        <button type="button" wire:click="$set('chatFilter', 'groups')" class="px-2.5 sm:px-3 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-semibold transition-all cursor-pointer text-center whitespace-nowrap {{ $chatFilter === 'groups' ? 'bg-white dark:bg-[#7c3aed] text-[#6d28d9] dark:text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">Cohorts</button>
                                        <button type="button" wire:click="$set('chatFilter', 'direct')" class="px-2.5 sm:px-3 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-semibold transition-all cursor-pointer text-center whitespace-nowrap {{ $chatFilter === 'direct' ? 'bg-white dark:bg-[#7c3aed] text-[#6d28d9] dark:text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">Direct</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Scrollable Chats Feed -->
                        <div class="flex-1 overflow-y-auto overscroll-contain bg-white dark:bg-[#111b21] divide-y divide-gray-100 dark:divide-gray-800/60 pb-[env(safe-area-inset-bottom,1.5rem)]">
                            @forelse($allRooms as $chat)
                                @php
                                    $isCourse = $chat->type === 'course';
                                    $displayName = $chat->displayNameFor(auth()->user());
                                    $lastMsg = $chat->latestMessage;
                                    $otherUser = $chat->members->firstWhere('id', '!=', auth()->id());
                                    $avatar = $isCourse ? null : $otherUser?->getFilamentAvatarUrl();
                                    $initials = strtoupper(substr($displayName, 0, 2));
                                    $lastSender = $lastMsg ? ($lastMsg->user_id === auth()->id() ? 'You' : ($lastMsg->user?->first_name ?? 'Member')) : null;
                                    $lastMsgPreview = $lastMsg ? ($lastMsg->body ?: ($lastMsg->attachment_name ? '📎 '.$lastMsg->attachment_name : 'Sent an attachment')) : 'No messages yet';
                                    $badgeLabel = $isCourse ? ($chat->course?->code ?? 'Cohort') : null;
                                @endphp
                                <div 
                                    wire:click="selectRoom({{ $chat->id }})"
                                    class="flex items-center gap-3.5 px-4 py-3 hover:bg-gray-50 dark:hover:bg-[#202c33]/70 active:bg-gray-100 dark:active:bg-[#202c33] cursor-pointer transition-colors"
                                    wire:key="chat-room-{{ $chat->id }}"
                                >
                                    <!-- Avatar with Online Dot -->
                                    <div class="relative flex-shrink-0">
                                        @if ($isCourse)
                                            <div class="w-11 h-11 rounded-full bg-gradient-to-br from-[#00a884] to-[#008069] text-white font-bold flex items-center justify-center text-sm shadow-xs">
                                                <x-heroicon-s-academic-cap class="w-5 h-5" />
                                            </div>
                                        @elseif ($avatar)
                                            <img src="{{ $avatar }}" alt="{{ $displayName }}" class="w-11 h-11 rounded-full object-cover border border-gray-200 dark:border-gray-700">
                                        @else
                                            <div class="w-11 h-11 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center text-sm shadow-xs">
                                                {{ $initials }}
                                            </div>
                                        @endif
                                        @if(!$isCourse)
                                            <span class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white dark:border-[#111b21] rounded-full"></span>
                                        @endif
                                    </div>

                                    <!-- Chat Info -->
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between mb-0.5">
                                            <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ $displayName }}</h4>
                                            @if ($lastMsg)
                                                <span class="text-[11px] text-gray-400 font-medium shrink-0">{{ $lastMsg->created_at?->format('H:i') }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                                @if ($lastSender)
                                                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ $lastSender }}:</span>
                                                @endif
                                                {{ $lastMsgPreview }}
                                            </p>
                                            @if($badgeLabel)
                                                <span class="text-[10px] font-bold px-1.5 py-0.5 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 rounded shrink-0">
                                                    {{ $badgeLabel }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="py-12 text-center text-xs text-gray-400">
                                    No active chats found.
                                </div>
                            @endforelse
                        </div>

                    </div>
                @endif
            @endif

            {{-- ===================== TAB 2: SCORES (RESULTS BOARD) ===================== --}}
            @if ($tab === 'results' || $tab === 'scores')
                @php
                    $resultsData = $this->results;
                    $resStats = $resultsData['stats'];
                    $resItems = $resultsData['items'];
                    $resTasks = $resultsData['tasks'] ?? collect();
                    $activeTask = $resultsData['active_task'] ?? $resTasks->first();
                @endphp
                <div class="flex-1 overflow-y-auto overscroll-contain p-3 sm:p-4 space-y-3 bg-slate-50 dark:bg-[#0b141a] pb-[env(safe-area-inset-bottom,1.5rem)]" x-data="{ showMyRecords: false }">
                    
                    {{-- Search & Filter Controls --}}
                    <div class="bg-white dark:bg-[#111b21] p-3.5 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-xs space-y-2.5">
                        <div class="relative">
                            <input 
                                type="search" 
                                wire:model.live.debounce.300ms="resultsSearch" 
                                placeholder="Search test or task title..." 
                                class="w-full bg-gray-100 dark:bg-[#202c33] border-0 rounded-xl pl-9 pr-3.5 py-2 text-xs sm:text-sm text-gray-900 dark:text-white placeholder-gray-500 focus:ring-1 focus:ring-emerald-500 outline-none"
                            >
                            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        
                        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                            <button type="button" wire:click="$set('resultsFilter', 'all')" class="px-3 py-1 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $resultsFilter === 'all' ? 'bg-[#008069] text-white shadow-xs' : 'bg-gray-100 dark:bg-[#202c33] text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">All</button>
                            <button type="button" wire:click="$set('resultsFilter', 'quiz')" class="px-3 py-1 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $resultsFilter === 'quiz' ? 'bg-[#008069] text-white shadow-xs' : 'bg-gray-100 dark:bg-[#202c33] text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">Quizzes</button>
                            <button type="button" wire:click="$set('resultsFilter', 'assignment')" class="px-3 py-1 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $resultsFilter === 'assignment' ? 'bg-[#008069] text-white shadow-xs' : 'bg-gray-100 dark:bg-[#202c33] text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">Assignments</button>
                            <button type="button" wire:click="$set('resultsFilter', 'assessment')" class="px-3 py-1 rounded-full text-xs font-semibold transition-colors shrink-0 {{ $resultsFilter === 'assessment' ? 'bg-[#008069] text-white shadow-xs' : 'bg-gray-100 dark:bg-[#202c33] text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}">Assessments</button>
                        </div>
                    </div>

                    {{-- Graded Task Selector --}}
                    @if ($resTasks->isNotEmpty())
                        <div class="p-3 sm:p-4 rounded-2xl bg-white dark:bg-[#111b21] border border-gray-200 dark:border-gray-800 shadow-xs">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20">
                                    <x-heroicon-s-funnel class="w-4 h-4" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <label for="taskFilterDropdown" class="block text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-0.5">
                                        Recent Graded Tasks
                                    </label>
                                    <select 
                                        id="taskFilterDropdown"
                                        wire:change="selectTask($event.target.value)"
                                        class="w-full text-xs font-bold rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/80 text-gray-800 dark:text-white py-2 pl-3 pr-8 focus:ring-1 focus:ring-emerald-500 outline-none transition cursor-pointer">
                                        @foreach ($resTasks as $task)
                                            <option value="{{ $task['id'] }}" @selected(($activeTask['id'] ?? '') === $task['id'])>
                                                {{ $task['short_title'] }}: {{ $task['title'] }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Active Graded Task Score Board Card & Candidates List --}}
                        @if ($activeTask)
                            <div class="rounded-2xl border border-gray-200 dark:border-gray-800 bg-white dark:bg-[#111b21] shadow-xs overflow-hidden">
                                {{-- Task Header Banner --}}
                                <div class="p-3 sm:p-4 bg-gray-50 dark:bg-[#111b21] border-b border-gray-200/80 dark:border-gray-800/80 flex flex-col xs:flex-row xs:items-center justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 mb-1 flex-wrap">
                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-extrabold uppercase {{
                                                $activeTask['type'] === 'quiz' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-300' :
                                                 ($activeTask['type'] === 'assignment' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/60 dark:text-amber-300')
                                            }}">
                                                {{ $activeTask['short_title'] }}
                                            </span>
                                            <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 truncate">{{ $activeTask['course'] }}</span>
                                        </div>
                                        <h3 class="text-xs sm:text-sm md:text-base font-black text-gray-900 dark:text-white leading-snug break-words">
                                            {{ $activeTask['title'] }}
                                        </h3>
                                    </div>

                                    <div class="flex items-center gap-3 shrink-0 pt-1 xs:pt-0 border-t xs:border-t-0 border-gray-100 dark:border-gray-800/60 text-right">
                                        <div>
                                            <span class="text-[8px] xs:text-[9px] font-bold uppercase tracking-wider text-gray-400 block">Candidates</span>
                                            <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">{{ $activeTask['candidates_count'] }} graded</span>
                                        </div>
                                        <div class="border-l border-gray-200 dark:border-gray-700 pl-2.5">
                                            <span class="text-[8px] xs:text-[9px] font-bold uppercase tracking-wider text-gray-400 block">Class Avg</span>
                                            <span class="text-xs sm:text-sm font-black text-emerald-600 dark:text-emerald-400">{{ $activeTask['average_score'] }}%</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Candidates Score List (Mobile-safe fit, no clipping) --}}
                                <div class="p-1.5 sm:p-3 divide-y divide-gray-100 dark:divide-gray-800/60">
                                    @if (!empty($activeTask['candidates']) && count($activeTask['candidates']) > 0)
                                        @foreach ($activeTask['candidates'] as $candidate)
                                            <div class="py-2 px-1.5 sm:px-2.5 flex items-center justify-between gap-1.5 xs:gap-2 hover:bg-gray-50/70 dark:hover:bg-gray-800/40 rounded-xl transition {{ $candidate['is_self'] ? 'bg-emerald-50/30 dark:bg-emerald-950/20' : '' }}">
                                                <div class="flex items-center gap-1.5 xs:gap-2 min-w-0 flex-1">
                                                    {{-- Candidate Rank Badge --}}
                                                    <div class="w-5 h-5 xs:w-6 xs:h-6 rounded-md xs:rounded-lg shrink-0 flex items-center justify-center font-black text-[10px] xs:text-[11px] {{
                                                        $candidate['rank'] === 1 ? 'bg-amber-400 text-white shadow-xs' :
                                                        ($candidate['rank'] === 2 ? 'bg-slate-300 dark:bg-slate-600 text-slate-800 dark:text-white' :
                                                        ($candidate['rank'] === 3 ? 'bg-amber-600 text-white' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400'))
                                                    }}">
                                                        #{{ $candidate['rank'] }}
                                                    </div>

                                                    <img src="{{ $candidate['candidate_avatar'] }}" alt="{{ $candidate['candidate_name'] }}" class="w-6 h-6 xs:w-7 xs:h-7 sm:w-8 sm:h-8 rounded-full object-cover shrink-0 border border-gray-200 dark:border-gray-700" />

                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex items-center gap-1 flex-wrap">
                                                            <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white break-words leading-tight">
                                                                {{ $candidate['candidate_name'] }}
                                                            </span>
                                                            @if ($candidate['is_self'])
                                                                <span class="px-1 py-0.1 rounded text-[8px] xs:text-[9px] font-extrabold bg-[#008069] text-white shrink-0">YOU</span>
                                                            @endif
                                                        </div>
                                                        <span class="text-[9px] xs:text-[10px] text-gray-400 dark:text-gray-500 block truncate">Graded {{ $candidate['graded_at'] }}</span>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-1 xs:gap-1.5 shrink-0 text-right">
                                                    <span class="px-1 xs:px-1.5 py-0.5 rounded text-[8px] xs:text-[9px] sm:text-[10px] font-bold {{ 
                                                        $candidate['status_color'] === 'success' 
                                                            ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' 
                                                            : ($candidate['status_color'] === 'warning' 
                                                                ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300' 
                                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300') 
                                                    }}">
                                                        {{ $candidate['status'] }}
                                                    </span>
                                                    <div class="text-xs xs:text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400 min-w-[34px] xs:min-w-[40px] text-right">
                                                        {{ $candidate['score'] }}
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="p-6 text-center text-xs text-gray-500 dark:text-gray-400">
                                            No candidates found for this task.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="p-8 text-center rounded-2xl bg-white dark:bg-[#111b21] border border-gray-200 dark:border-gray-800">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 mx-auto flex items-center justify-center mb-3">
                                <x-heroicon-o-document-magnifying-glass class="w-6 h-6" />
                            </div>
                            <h4 class="font-bold text-gray-800 dark:text-gray-200 text-sm">No recent graded tasks found</h4>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Graded quizzes, assignments, and assessments will appear here.</p>
                        </div>
                    @endif

                    {{-- Personal Evaluation Records Collapsible Section --}}
                    @if ($resItems->isNotEmpty())
                        <div class="bg-white dark:bg-[#111b21] p-3.5 sm:p-4 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-xs" x-data="{ showPersonalRecords: false }">
                            <div @click="showPersonalRecords = !showPersonalRecords" class="flex items-center justify-between cursor-pointer select-none gap-2">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <div class="w-8 h-8 rounded-xl bg-emerald-500/10 text-[#008069] dark:text-emerald-400 flex items-center justify-center shrink-0">
                                        <x-heroicon-s-clipboard-document-check class="w-4.5 h-4.5" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                            <span>Personal Evaluation Records</span>
                                            <span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                                {{ $resItems->count() }} records
                                            </span>
                                        </h3>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                            Your individual completed grades and feedback across evaluations.
                                        </p>
                                    </div>
                                </div>
                                <button type="button" class="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-transform duration-200" :class="showPersonalRecords ? 'rotate-180' : ''">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            </div>

                            {{-- Collapsible Content --}}
                            <div x-show="showPersonalRecords" x-collapse class="mt-3.5 pt-3.5 border-t border-gray-100 dark:border-gray-800 space-y-3">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    @foreach ($resItems as $item)
                                        <div class="p-3.5 rounded-2xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800/80 shadow-2xs flex flex-col justify-between gap-2.5">
                                            <div class="flex items-start justify-between gap-3">
                                                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                                    <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center font-black text-xs {{ 
                                                        $item['type'] === 'quiz' 
                                                            ? 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800/50' 
                                                            : ($item['type'] === 'assignment' 
                                                                ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50' 
                                                                : 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-200 dark:border-amber-800/50') 
                                                    }}">
                                                        {{ $item['type_badge'] }}
                                                    </div>

                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex items-center gap-1.5 flex-wrap">
                                                            <span class="text-[9px] font-extrabold uppercase px-1.5 py-0.2 rounded {{ 
                                                                $item['type'] === 'quiz' 
                                                                    ? 'bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300' 
                                                                    : ($item['type'] === 'assignment' 
                                                                        ? 'bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300' 
                                                                        : 'bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300') 
                                                            }}">
                                                                {{ $item['type_label'] }}
                                                            </span>
                                                            <span class="text-[10px] text-gray-400 dark:text-gray-500 truncate">{{ $item['date_formatted'] }}</span>
                                                        </div>

                                                        <h4 class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white leading-snug break-words mt-1">
                                                            {{ $item['title'] }}
                                                        </h4>
                                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $item['course'] }}</p>
                                                    </div>
                                                </div>

                                                <div class="flex flex-col items-end shrink-0 gap-1 text-right">
                                                    <div class="text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400">
                                                        {{ $item['score_display'] }}
                                                    </div>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold {{ 
                                                        $item['status_color'] === 'success' 
                                                            ? 'bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300' 
                                                            : ($item['status_color'] === 'warning' 
                                                                ? 'bg-amber-100 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300' 
                                                                : 'bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300') 
                                                    }}">
                                                        {{ $item['status'] }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            {{-- ===================== TAB 3: FRIENDS & STUDENT DIRECTORY ===================== --}}
            @if ($tab === 'friends')
                @php
                    $directory = $this->directory;
                    $friendsList = $this->friends;
                    $pendingList = $this->pendingRequests;
                @endphp
                <div
                    class="flex-1 overflow-y-auto overscroll-contain px-3 sm:px-5 py-3.5 sm:py-5 bg-[#f9f8fe] dark:bg-[#0f0d1a] pb-[max(2rem,env(safe-area-inset-bottom,1.5rem))]"
                    x-data="{ friendsView: 'all' }"
                >
                    <div class="max-w-5xl mx-auto space-y-4">

                        {{-- Search + Quick Section Switcher Bar --}}
                        <div class="bg-white dark:bg-[#171329] p-3 sm:p-4 rounded-2xl border border-purple-100 dark:border-[#2a2447] shadow-xs space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                <div class="min-w-0">
                                    <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white tracking-tight">Friends &amp; Classmates</h2>
                                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">Connect with peers, accept requests, and start direct study chats.</p>
                                </div>

                                <div class="grid grid-cols-3 sm:flex items-center gap-1 p-1 rounded-xl sm:rounded-full bg-purple-100/65 dark:bg-[#100d1f] border border-purple-200/60 dark:border-[#2a2447] shrink-0">
                                    <button
                                        type="button"
                                        @click="friendsView = 'all'"
                                        :class="friendsView === 'all' ? 'bg-white dark:bg-[#7c3aed] text-[#6d28d9] dark:text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300'"
                                        class="px-2.5 sm:px-3 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-bold transition-all cursor-pointer text-center"
                                    >
                                        All
                                    </button>
                                    <button
                                        type="button"
                                        @click="friendsView = 'friends'"
                                        :class="friendsView === 'friends' ? 'bg-white dark:bg-[#7c3aed] text-[#6d28d9] dark:text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300'"
                                        class="px-2.5 sm:px-3 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-bold transition-all cursor-pointer text-center whitespace-nowrap"
                                    >
                                        Friends ({{ $friendsList->count() }})
                                    </button>
                                    <button
                                        type="button"
                                        @click="friendsView = 'discover'"
                                        :class="friendsView === 'discover' ? 'bg-white dark:bg-[#7c3aed] text-[#6d28d9] dark:text-white shadow-2xs' : 'text-slate-600 dark:text-slate-300'"
                                        class="px-2.5 sm:px-3 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-bold transition-all cursor-pointer text-center whitespace-nowrap"
                                    >
                                        Discover ({{ $directory['total'] }})
                                    </button>
                                </div>
                            </div>

                            <div class="relative">
                                <input
                                    type="search"
                                    wire:model.live.debounce.300ms="directorySearch"
                                    placeholder="Search classmates by name or course..."
                                    class="w-full h-10 bg-[#f9f8fe] dark:bg-[#211c3a] border border-purple-200/80 dark:border-[#2a2447] rounded-full pl-9 pr-9 text-xs sm:text-sm text-slate-900 dark:text-white placeholder-slate-400 focus:border-[#7c3aed] focus:ring-2 focus:ring-purple-500/20 outline-none transition"
                                >
                                <svg class="w-4 h-4 text-slate-400 absolute left-3.5 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                @if (trim($directorySearch) !== '')
                                    <button
                                        type="button"
                                        wire:click="$set('directorySearch', '')"
                                        aria-label="Clear search"
                                        class="absolute right-2.5 top-2 w-6 h-6 rounded-full inline-flex items-center justify-center text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-purple-100 dark:hover:bg-white/10 transition cursor-pointer"
                                    >
                                        <x-heroicon-o-x-mark class="w-4 h-4" />
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- 1. Pending Friend Requests Banner (Pinned Above Lists When Present) --}}
                        @if ($pendingList->count() > 0)
                            <div class="bg-white dark:bg-[#171329] p-3.5 sm:p-4 rounded-2xl border border-rose-200/80 dark:border-rose-900/40 shadow-xs space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-rose-600 dark:text-rose-400 flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                                        <span>Friend Requests</span>
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300">
                                        {{ $pendingList->count() }} pending
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                    @foreach ($pendingList as $req)
                                        @php
                                            $requester = $req->requester;
                                            $reqLabels = $requester ? $requester->getCourseIntakeLabels() : [];
                                            $reqAvatar = $requester?->getFilamentAvatarUrl();
                                            $reqName = $requester?->name ?? 'Unknown';
                                            $reqInitials = collect(explode(' ', trim($reqName)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'U';
                                        @endphp
                                        <div class="p-3 rounded-xl border border-rose-100/90 dark:border-rose-900/30 bg-rose-50/35 dark:bg-rose-950/15 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                @if ($reqAvatar)
                                                    <img src="{{ $reqAvatar }}" alt="{{ $reqName }}" class="w-10 h-10 rounded-full object-cover border border-rose-200/80 dark:border-rose-800/50 shrink-0">
                                                @else
                                                    <span class="w-10 h-10 rounded-full bg-gradient-to-br from-rose-500 to-purple-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                                        {{ $reqInitials }}
                                                    </span>
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <button type="button" wire:click="showProfile({{ $requester?->id ?? 0 }})" class="font-bold text-sm text-slate-900 dark:text-white truncate text-left cursor-pointer hover:text-[#7c3aed] transition block max-w-full">
                                                        {{ $reqName }}
                                                    </button>
                                                    @if (!empty($reqLabels))
                                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                                            {{ $reqLabels[0]['label'] }}
                                                            @if (count($reqLabels) > 1)
                                                                <span>+{{ count($reqLabels) - 1 }}</span>
                                                            @endif
                                                        </p>
                                                    @else
                                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">Sent you a friend request</p>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="grid grid-cols-2 sm:flex items-center gap-1.5 shrink-0">
                                                <button type="button" wire:click="acceptRequest({{ $req->id }})" class="px-3.5 py-2 sm:py-1.5 rounded-full text-xs font-semibold bg-[#7c3aed] hover:bg-[#6d28d9] text-white transition cursor-pointer text-center">
                                                    Accept
                                                </button>
                                                <button type="button" wire:click="declineRequest({{ $req->id }})" class="px-3 py-2 sm:py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-[#211c3a] border border-slate-200 dark:border-[#342d56] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#2a2447] transition cursor-pointer text-center">
                                                    Decline
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- 2. My Friends Grid --}}
                        <div
                            x-show="friendsView === 'all' || friendsView === 'friends'"
                            class="bg-white dark:bg-[#171329] p-3.5 sm:p-4 rounded-2xl border border-purple-100 dark:border-[#2a2447] shadow-xs space-y-3"
                        >
                            <div class="flex items-center justify-between gap-2 px-0.5">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-white">My Friends</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 dark:bg-[#211c3a] text-[#6d28d9] dark:text-purple-300 border border-purple-200/70 dark:border-purple-800/40">
                                    {{ $friendsList->count() }} connected
                                </span>
                            </div>

                            @if ($friendsList->count() === 0)
                                <div class="p-6 text-center rounded-xl bg-[#f9f8fe] dark:bg-[#120e24] border border-dashed border-purple-200/80 dark:border-[#2a2447]">
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">No friends yet. Connect with classmates in the directory below!</p>
                                </div>
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                    @foreach ($friendsList as $friend)
                                        @php
                                            $friendAvatar = $friend->getFilamentAvatarUrl();
                                            $friendInitials = collect(explode(' ', trim($friend->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'U';
                                            $friendLabels = $friend->getCourseIntakeLabels();
                                            $friendLevel = $friend->proficiency ?: $friend->track;
                                        @endphp
                                        <div class="p-3 rounded-xl border border-purple-100/90 dark:border-[#2a2447] bg-[#fcfbfe] dark:bg-[#131024] hover:border-purple-300 dark:hover:border-purple-700/60 transition flex items-center justify-between gap-2.5">
                                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                <div class="relative shrink-0">
                                                    @if ($friendAvatar)
                                                        <img src="{{ $friendAvatar }}" alt="{{ $friend->name }}" class="w-10 h-10 rounded-full object-cover border border-purple-200 dark:border-purple-800">
                                                    @else
                                                        <span class="w-10 h-10 rounded-full bg-gradient-to-br from-[#7c3aed] to-[#6d28d9] text-white font-bold text-xs flex items-center justify-center shadow-2xs">
                                                            {{ $friendInitials }}
                                                        </span>
                                                    @endif
                                                    <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 border-2 border-white dark:border-[#131024]"></span>
                                                </div>

                                                <div class="min-w-0 flex-1">
                                                    <button type="button" wire:click="showProfile({{ $friend->id }})" class="font-bold text-xs sm:text-sm text-slate-900 dark:text-white truncate block max-w-full text-left cursor-pointer hover:text-[#7c3aed] transition">
                                                        {{ $friend->name }}
                                                    </button>
                                                    @if (!empty($friendLabels))
                                                        <div class="flex items-center gap-1 mt-1 flex-wrap">
                                                            @foreach ($friendLabels as $fl)
                                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $fl['color']['badge_bg'] ?? 'bg-purple-100 text-purple-700' }} inline-flex items-center gap-1 max-w-full">
                                                                    <span class="truncate">{{ $fl['label'] }}</span>
                                                                    <span class="font-bold opacity-90 shrink-0">({{ number_format($fl['xp']) }} XP)</span>
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                                            {{ $friendLevel ? $friendLevel : 'Enrolled Student' }}
                                                        </p>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1 shrink-0">
                                                <button type="button" wire:click="openDirect({{ $friend->id }})" title="Message friend" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-purple-100/80 dark:bg-purple-900/40 text-[#6d28d9] dark:text-purple-200 hover:bg-purple-200/80 dark:hover:bg-purple-900/60 text-[11px] font-semibold transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                                    <span>Chat</span>
                                                </button>
                                                <button type="button" wire:click="removeFriend({{ $friend->id }})" wire:confirm="Remove this friend?" title="Remove friend" class="w-8 h-8 rounded-full inline-flex items-center justify-center text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition cursor-pointer">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- 3. Discover / Student Directory Cards --}}
                        <div
                            x-show="friendsView === 'all' || friendsView === 'discover'"
                            class="bg-white dark:bg-[#171329] p-3.5 sm:p-4 rounded-2xl border border-purple-100 dark:border-[#2a2447] shadow-xs space-y-3"
                        >
                            <div class="flex items-center justify-between gap-2 px-0.5">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-slate-800 dark:text-white">Student Directory</span>
                                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Showing {{ $directory['shown'] }} of {{ $directory['total'] }}</span>
                            </div>

                            @if ($directory['rows']->count() > 0)
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 sm:gap-3">
                                    @foreach ($directory['rows'] as $person)
                                        @php
                                            $personAvatar = $person['avatar_url'] ?? null;
                                            $personInitials = collect(explode(' ', trim((string) $person['name'])))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'ST';
                                            $visibleLabels = array_slice($person['course_intake_labels'] ?? [], 0, 2);
                                            $extraLabelCount = max(0, count($person['course_intake_labels'] ?? []) - 2);
                                        @endphp
                                        <div class="p-3.5 rounded-2xl border border-purple-100/90 dark:border-[#2a2447] bg-[#fcfbfe] dark:bg-[#131024] hover:border-purple-300 dark:hover:border-purple-700/60 transition flex flex-col justify-between gap-3">
                                            {{-- Top Identity Row --}}
                                            <div class="flex items-start justify-between gap-2.5">
                                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                    @if ($personAvatar)
                                                        <img src="{{ $personAvatar }}" alt="{{ $person['name'] }}" class="w-10 h-10 rounded-full object-cover border border-purple-200 dark:border-purple-800 shrink-0">
                                                    @else
                                                        <span class="w-10 h-10 rounded-full bg-gradient-to-br from-violet-500 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                                            {{ $personInitials }}
                                                        </span>
                                                    @endif
                                                    <div class="min-w-0 flex-1">
                                                        <button
                                                            type="button"
                                                            wire:click="showProfile({{ $person['id'] }})"
                                                            class="font-bold text-sm text-slate-900 dark:text-white hover:text-[#7c3aed] dark:hover:text-purple-300 transition text-left truncate block max-w-full cursor-pointer"
                                                            title="View learner profile"
                                                        >
                                                            {{ $person['name'] }}
                                                        </button>
                                                        <div class="flex items-center gap-1.5 mt-0.5 text-[11px] flex-wrap">
                                                            @if ($person['shared_count'] > 0)
                                                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold inline-flex items-center gap-1">
                                                                    <x-heroicon-o-book-open class="w-3 h-3" />
                                                                    <span>{{ $person['shared_count'] }} {{ $person['shared_count'] === 1 ? 'course' : 'courses' }} in common</span>
                                                                </span>
                                                            @else
                                                                <span class="text-slate-500 dark:text-slate-400">Thinker HUB Learner</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>

                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-200/70 dark:border-amber-500/20 font-bold text-[11px] shrink-0">
                                                    <x-heroicon-s-bolt class="w-3 h-3 text-amber-500" />
                                                    <span>{{ number_format($person['xp']) }} XP</span>
                                                </span>
                                            </div>

                                            {{-- Course Pills (when enrolled) --}}
                                            @if (!empty($visibleLabels))
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    @foreach ($visibleLabels as $cil)
                                                        <span class="px-2 py-0.5 rounded-full {{ $cil['color']['badge_bg'] ?? 'bg-purple-100 text-purple-700' }} font-semibold text-[10px] inline-flex items-center gap-1 max-w-full">
                                                            <x-heroicon-o-academic-cap class="w-3 h-3 shrink-0" />
                                                            <span class="truncate">{{ $cil['label'] }}</span>
                                                            <span class="font-bold opacity-90 shrink-0">({{ number_format($cil['xp']) }} XP)</span>
                                                        </span>
                                                    @endforeach
                                                    @if ($extraLabelCount > 0)
                                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-[10px] font-semibold">
                                                            +{{ $extraLabelCount }} more
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif

                                            {{-- Bottom Action Bar --}}
                                            <div class="pt-2.5 border-t border-purple-100/80 dark:border-[#2a2447] flex items-center justify-between gap-2">
                                                <button
                                                    type="button"
                                                    wire:click="showProfile({{ $person['id'] }})"
                                                    class="text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-[#7c3aed] dark:hover:text-purple-300 transition cursor-pointer inline-flex items-center gap-1"
                                                >
                                                    <span>View Profile</span>
                                                    @if (count($person['badge_icons']) > 0)
                                                        <span class="text-[11px]">{{ implode('', $person['badge_icons']) }}</span>
                                                    @endif
                                                </button>

                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    @if ($person['friendship']['state'] === 'friends')
                                                        <button
                                                            type="button"
                                                            wire:click="openDirect({{ $person['id'] }})"
                                                            class="px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/25 inline-flex items-center gap-1 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 transition cursor-pointer"
                                                        >
                                                            <x-heroicon-s-check-circle class="w-3.5 h-3.5" />
                                                            <span>Friends</span>
                                                        </button>
                                                    @elseif ($person['friendship']['state'] === 'sent')
                                                        <span class="text-[11px] text-slate-400 font-semibold">Requested</span>
                                                        <button
                                                            type="button"
                                                            wire:click="removeFriend({{ $person['id'] }})"
                                                            class="px-3 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-[#211c3a] border border-slate-200 dark:border-[#342d56] text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-[#2a2447] transition cursor-pointer"
                                                        >
                                                            Cancel
                                                        </button>
                                                    @elseif ($person['friendship']['state'] === 'incoming')
                                                        <button
                                                            type="button"
                                                            wire:click="acceptRequest({{ $person['friendship']['friendship_id'] }})"
                                                            class="px-3 py-1.5 rounded-full text-xs font-semibold bg-[#7c3aed] text-white hover:bg-[#6d28d9] transition cursor-pointer"
                                                        >
                                                            Accept
                                                        </button>
                                                        <button
                                                            type="button"
                                                            wire:click="declineRequest({{ $person['friendship']['friendship_id'] }})"
                                                            class="px-3 py-1.5 rounded-full text-xs font-semibold bg-white dark:bg-[#211c3a] border border-slate-200 dark:border-[#342d56] text-slate-600 dark:text-slate-300 hover:bg-slate-50 transition cursor-pointer"
                                                        >
                                                            Decline
                                                        </button>
                                                    @else
                                                        <button
                                                            type="button"
                                                            wire:click="sendRequest({{ $person['id'] }})"
                                                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold bg-[#7c3aed] text-white hover:bg-[#6d28d9] shadow-2xs transition inline-flex items-center gap-1 cursor-pointer"
                                                        >
                                                            <x-heroicon-s-user-plus class="w-3.5 h-3.5" />
                                                            <span>Add friend</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="p-8 text-center rounded-xl bg-[#f9f8fe] dark:bg-[#120e24] border border-dashed border-purple-200/80 dark:border-[#2a2447]">
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">No students match your search criteria.</p>
                                </div>
                            @endif
                        </div>

                    </div>
                </div>
            @endif

            {{-- ===================== TAB 4: RANKS (LEADERBOARD) ===================== --}}
            @if ($tab === 'leaderboard' || $tab === 'ranks')
                @php
                    $leaderboard = $this->leaderboard;
                    $allRows = $leaderboard['rows'];
                    $top5 = $allRows->take(5);
                    $remaining = $allRows->slice(5);
                    $userInTop5 = $top5->contains('user_id', auth()->id());
                    $myRowInList = $allRows->firstWhere('user_id', auth()->id());
                    $xpBreakdown = $this->myXpBreakdown;
                @endphp
                <div class="flex-1 overflow-y-auto overscroll-contain p-3 sm:p-4 space-y-3 bg-slate-50 dark:bg-[#0b141a] pb-[env(safe-area-inset-bottom,1.5rem)]">
                    
                    {{-- Class Selector Switch (if enrolled in multiple classes) --}}
                    @if ($leaderboard['enrolled_classes']->count() > 1)
                        <div class="bg-white dark:bg-[#111b21] p-3 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-xs space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                    <x-heroicon-m-arrows-right-left class="w-3.5 h-3.5 text-[#008069]" />
                                    <span>Switch Class Leaderboard:</span>
                                </span>
                            </div>
                            <div class="flex items-center gap-2 overflow-x-auto pb-1">
                                @foreach ($leaderboard['enrolled_classes'] as $cOption)
                                    @php
                                        $isSelected = ($leaderboard['selected_course_id'] === $cOption['course_id']) && ($leaderboard['selected_intake_id'] === $cOption['intake_id']);
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="selectLeaderboardClass({{ $cOption['course_id'] }}, {{ $cOption['intake_id'] ?? 'null' }})"
                                        class="px-3 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 whitespace-nowrap cursor-pointer {{ $isSelected ? 'bg-[#008069] text-white shadow-sm ring-2 ring-[#008069]/30' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
                                    >
                                        <x-heroicon-o-academic-cap class="w-3.5 h-3.5 shrink-0" />
                                        <span>{{ $cOption['label'] }}</span>
                                        <span class="px-1.5 py-0.2 rounded-md text-[10px] {{ $isSelected ? 'bg-white/20 text-white font-extrabold' : 'bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-semibold' }}">
                                            {{ number_format($cOption['xp']) }} XP
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- 1. TOP STUDENTS LEADERBOARD (TOP 5 WITH EXPAND/COLLAPSE) --}}
                    <div class="bg-white dark:bg-[#111b21] p-3.5 sm:p-4 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-xs" x-data="{ showAllLeaderboard: false }">
                        <div class="flex items-center justify-between gap-2 mb-2 flex-wrap">
                            <div class="flex items-center gap-2">
                                <x-heroicon-s-trophy class="w-5 h-5 text-amber-500" />
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                    <span>Leaderboard</span>
                                    @if ($leaderboard['active_class_label'])
                                        <span class="text-xs font-semibold text-[#008069] dark:text-emerald-400">({{ $leaderboard['active_class_label'] }})</span>
                                    @endif
                                </h3>
                            </div>
                            @if ($allRows->count() > 0)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300">
                                    Top {{ $allRows->count() }} Students
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">
                            Ranked by points accumulated in {{ $leaderboard['active_class_label'] ?? 'this course/class' }}.
                        </p>

                        @if ($allRows->count() === 0)
                            <div class="p-6 text-center text-xs text-gray-400">
                                No XP earned yet. Pass a quiz or complete a lesson to get on the board!
                            </div>
                        @else
                            <div class="space-y-1.5">
                                {{-- Top 5 Rows --}}
                                @foreach ($top5 as $row)
                                    @php $isMe = $row['user_id'] === auth()->id(); @endphp
                                    <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border {{ $isMe ? 'border-emerald-500/40 bg-emerald-50/40 dark:bg-emerald-950/20' : 'border-gray-100 dark:border-gray-800/80 bg-gray-50/50 dark:bg-gray-900/30' }} transition">
                                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                            <span class="w-6 text-center font-black text-xs {{ $row['rank'] <= 3 ? 'text-amber-500 font-extrabold' : 'text-gray-400' }}">
                                                #{{ $row['rank'] }}
                                            </span>
                                            
                                            <button 
                                                type="button" 
                                                wire:click="showProfile({{ $row['user_id'] }})"
                                                class="font-bold text-xs sm:text-sm text-left truncate flex items-center gap-1 {{ $isMe ? 'text-[#008069] dark:text-emerald-400' : 'text-gray-900 dark:text-white' }} hover:underline cursor-pointer"
                                                title="View learner profile"
                                            >
                                                <span class="truncate">{{ $row['name'] }}{{ $isMe ? ' (you)' : '' }}</span>
                                                <x-heroicon-m-sparkles class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                            </button>
                                        </div>

                                        <div class="flex items-center gap-3 shrink-0 text-right">
                                            {{-- Badges Count --}}
                                            <div class="flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400">
                                                <x-heroicon-s-trophy class="w-3.5 h-3.5 text-amber-500" />
                                                <span class="font-semibold">{{ $row['badge_count'] }}</span>
                                            </div>

                                            {{-- Course-specific XP --}}
                                            <div class="flex items-center gap-1 text-xs sm:text-sm font-black text-emerald-600 dark:text-emerald-400 min-w-[65px] justify-end">
                                                <x-heroicon-s-bolt class="w-3.5 h-3.5 text-amber-500" />
                                                <span>{{ number_format($row['xp']) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                {{-- Remaining Rows (Collapsible) --}}
                                @if ($remaining->isNotEmpty())
                                    <div x-show="showAllLeaderboard" x-collapse class="space-y-1.5">
                                        @foreach ($remaining as $row)
                                            @php $isMe = $row['user_id'] === auth()->id(); @endphp
                                            <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border {{ $isMe ? 'border-emerald-500/40 bg-emerald-50/40 dark:bg-emerald-950/20' : 'border-gray-100 dark:border-gray-800/80 bg-gray-50/50 dark:bg-gray-900/30' }} transition">
                                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                                    <span class="w-6 text-center font-bold text-xs text-gray-400">
                                                        #{{ $row['rank'] }}
                                                    </span>
                                                    
                                                    <button 
                                                        type="button" 
                                                        wire:click="showProfile({{ $row['user_id'] }})"
                                                        class="font-bold text-xs sm:text-sm text-left truncate flex items-center gap-1 {{ $isMe ? 'text-[#008069] dark:text-emerald-400' : 'text-gray-900 dark:text-white' }} hover:underline cursor-pointer"
                                                        title="View learner profile"
                                                    >
                                                        <span class="truncate">{{ $row['name'] }}{{ $isMe ? ' (you)' : '' }}</span>
                                                        <x-heroicon-m-sparkles class="w-3.5 h-3.5 text-amber-500 shrink-0" />
                                                    </button>
                                                </div>

                                                <div class="flex items-center gap-3 shrink-0 text-right">
                                                    <div class="flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400">
                                                        <x-heroicon-s-trophy class="w-3.5 h-3.5 text-amber-500" />
                                                        <span class="font-semibold">{{ $row['badge_count'] }}</span>
                                                    </div>

                                                    <div class="flex items-center gap-1 text-xs sm:text-sm font-black text-emerald-600 dark:text-emerald-400 min-w-[65px] justify-end">
                                                        <x-heroicon-s-bolt class="w-3.5 h-3.5 text-amber-500" />
                                                        <span>{{ number_format($row['xp']) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <div class="text-center pt-2">
                                        <button 
                                            type="button" 
                                            @click="showAllLeaderboard = !showAllLeaderboard" 
                                            class="px-4 py-1.5 rounded-full text-xs font-bold text-[#008069] dark:text-emerald-400 bg-emerald-500/10 hover:bg-emerald-500/20 transition cursor-pointer"
                                        >
                                            <span x-show="!showAllLeaderboard">View More (Rank 6–{{ $allRows->count() }})</span>
                                            <span x-show="showAllLeaderboard" style="display: none;">Collapse to Top 5</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- 2. COLLAPSIBLE XP EARNED & BADGES BREAKDOWN --}}
                    <div class="bg-white dark:bg-[#111b21] p-3.5 sm:p-4 rounded-2xl border border-gray-200 dark:border-gray-800 shadow-xs" x-data="{ showXpEarned: false }">
                        <div @click="showXpEarned = !showXpEarned" class="flex items-center justify-between cursor-pointer user-select-none gap-2">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0">
                                    <x-heroicon-s-bolt class="w-4 h-4" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                        <span>XP Earned & Badges</span>
                                        <span class="text-[10px] font-extrabold px-1.5 py-0.2 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">+{{ number_format($xpBreakdown['total_xp']) }} XP</span>
                                    </h3>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                        Tier: <strong>{{ $xpBreakdown['rank']['rank_name'] }}</strong> ({{ $xpBreakdown['rank']['multiplier'] }}x) • <strong>{{ number_format($xpBreakdown['total_coins']) }}</strong> Coins
                                    </p>
                                </div>
                            </div>
                            <button type="button" class="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                                <svg class="w-4 h-4 transition-transform duration-200" :class="showXpEarned ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                        </div>

                        {{-- Collapsible Content --}}
                        <div x-show="showXpEarned" x-collapse class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800 space-y-3">
                            {{-- Metrics Grid --}}
                            <div class="grid grid-cols-4 gap-2 text-center">
                                <div class="p-2 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block font-semibold">XP</span>
                                    <span class="text-xs sm:text-sm font-extrabold text-emerald-600 dark:text-emerald-400">+{{ number_format($xpBreakdown['total_xp']) }}</span>
                                </div>
                                <div class="p-2 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block font-semibold">Coins</span>
                                    <span class="text-xs sm:text-sm font-extrabold text-amber-500">{{ number_format($xpBreakdown['total_coins']) }}</span>
                                </div>
                                <div class="p-2 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block font-semibold">Streak</span>
                                    <span class="text-xs sm:text-sm font-extrabold text-orange-500">{{ $xpBreakdown['streak'] }}d</span>
                                </div>
                                <div class="p-2 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-100 dark:border-gray-800">
                                    <span class="text-[10px] text-gray-400 block font-semibold">Rank</span>
                                    <span class="text-xs sm:text-sm font-extrabold text-purple-500 truncate block">{{ $xpBreakdown['rank']['rank_name'] }}</span>
                                </div>
                            </div>

                            {{-- Badges Earned Showcase --}}
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                    <span class="font-bold text-gray-900 dark:text-white">Unlocked Badges</span>
                                    <span>{{ $xpBreakdown['earned_badges']->count() }} of {{ $xpBreakdown['total_available_badges'] }}</span>
                                </div>

                                @if ($xpBreakdown['earned_badges']->isEmpty())
                                    <div class="p-3 text-center text-xs text-gray-400 bg-gray-50 dark:bg-gray-800/40 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                                        No badges unlocked yet. Complete courses and quizzes to earn your first badge!
                                    </div>
                                @else
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($xpBreakdown['earned_badges'] as $badge)
                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-amber-500/10 border border-amber-500/20 text-xs text-amber-700 dark:text-amber-300 font-semibold" title="{{ $badge->description }}">
                                                <x-heroicon-s-trophy class="w-3.5 h-3.5 text-amber-500" />
                                                <span>{{ $badge->name }}</span>
                                                @if ($badge->xp_reward > 0)
                                                    <span class="text-[10px] text-emerald-600 dark:text-emerald-400 font-bold">+{{ $badge->xp_reward }} XP</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- Recent Point Activity --}}
                            @if (!empty($xpBreakdown['transactions']) && $xpBreakdown['transactions']->isNotEmpty())
                                <div class="space-y-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <h4 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1">
                                        <x-heroicon-s-clock class="w-3.5 h-3.5 text-gray-400" />
                                        <span>Recent Point Activity</span>
                                    </h4>
                                    <div class="space-y-1">
                                        @foreach ($xpBreakdown['transactions'] as $tx)
                                            <div class="p-2 rounded-lg bg-gray-50 dark:bg-gray-800/40 flex items-center justify-between text-xs">
                                                <span class="font-semibold text-gray-900 dark:text-white">{{ $tx->description }}</span>
                                                <span class="text-emerald-600 font-bold">+{{ number_format($tx->amount_xp ?: $tx->points) }} XP</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
            @endif

        </div>

        {{-- ===================== STUDENT XP & BADGE PROFILE MODAL ===================== --}}
        @if ($profileUser)
            <div 
                wire:click="closeProfile"
                @keydown.escape.window="$wire.closeProfile()"
                class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto"
            >
                <div 
                    wire:click.stop
                    class="w-full max-w-lg max-h-[90vh] bg-white dark:bg-[#111b21] rounded-2xl border border-gray-200 dark:border-gray-800 shadow-2xl overflow-hidden flex flex-col my-auto"
                >
                    {{-- Modal Header --}}
                    <div class="flex items-center justify-between p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50 dark:bg-[#111b21]">
                        <div class="flex items-center gap-2">
                            <div class="w-7 h-7 rounded-full bg-amber-500/10 text-amber-500 flex items-center justify-center">
                                <x-heroicon-s-trophy class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-tight">{{ 'XP & Badge Earnings' }}</h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ 'Learner Performance & Achievements' }}</p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeProfile" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 text-lg leading-none p-1 cursor-pointer">
                            &times;
                        </button>
                    </div>

                    {{-- Modal Body --}}
                    <div class="p-4 overflow-y-auto space-y-4 max-h-[calc(90vh-4.5rem)]">
                        {{-- Hero Card --}}
                        <div class="flex items-center gap-3.5 p-3.5 rounded-xl bg-gray-50 dark:bg-[#1b2730] border border-gray-100 dark:border-gray-800">
                            @if ($profileUser['avatar'])
                                <img src="{{ $profileUser['avatar'] }}" alt="{{ $profileUser['name'] }}" class="w-14 h-14 rounded-full object-cover border-2 border-[#008069]">
                            @else
                                <div class="w-14 h-14 rounded-full bg-[#008069] text-white font-black text-lg flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($profileUser['name'], 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h4 class="text-base font-bold text-gray-900 dark:text-white leading-tight">{{ $profileUser['name'] }}</h4>
                                    @if ($profileUser['is_self'])
                                        <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#008069] text-white">You</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 mt-1 text-xs">
                                    <span class="text-[#008069] dark:text-emerald-400 font-semibold">{{ $profileUser['rank_tier']['rank_name'] ?? 'Scholar' }}</span>
                                    @if (($profileUser['streak'] ?? 0) > 0)
                                        <span class="text-orange-500 font-semibold inline-flex items-center gap-0.5">
                                            <x-heroicon-s-fire class="w-3.5 h-3.5" />
                                            <span>{{ $profileUser['streak'] }}-Day Streak</span>
                                        </span>
                                    @endif
                                </div>
                                @if (!empty($profileUser['course_intake_labels']))
                                    <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                        @foreach ($profileUser['course_intake_labels'] as $cil)
                                            <span class="px-2 py-0.5 rounded-md {{ $cil['color']['badge_bg'] ?? 'bg-purple-100 text-purple-700' }} font-bold text-[10px] inline-flex items-center gap-1">
                                                <x-heroicon-o-academic-cap class="w-3 h-3" />
                                                <span>{{ $cil['label'] }}</span>
                                                <span class="font-extrabold opacity-90">({{ number_format($cil['xp']) }} XP)</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Bio if available --}}
                        @if (filled($profileUser['bio']))
                            <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800 text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                                {{ $profileUser['bio'] }}
                            </div>
                        @endif

                        {{-- Stats Grid --}}
                        <div class="grid grid-cols-4 gap-2 text-center">
                            <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
                                <x-heroicon-s-bolt class="w-4 h-4 text-amber-500 mx-auto mb-0.5" />
                                <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">{{ number_format($profileUser['xp']) }}</span>
                                <span class="text-[9px] text-gray-400 font-semibold uppercase">Lifetime XP</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
                                <x-heroicon-s-circle-stack class="w-4 h-4 text-amber-600 mx-auto mb-0.5" />
                                <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">{{ number_format($profileUser['coins']) }}</span>
                                <span class="text-[9px] text-gray-400 font-semibold uppercase">Coins</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
                                <x-heroicon-s-trophy class="w-4 h-4 text-amber-500 mx-auto mb-0.5" />
                                <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">{{ $profileUser['badge_count'] }}</span>
                                <span class="text-[9px] text-gray-400 font-semibold uppercase">Badges</span>
                            </div>
                            <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/50 border border-gray-100 dark:border-gray-800">
                                <x-heroicon-o-book-open class="w-4 h-4 text-[#008069] mx-auto mb-0.5" />
                                <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">{{ $profileUser['courses_count'] }}</span>
                                <span class="text-[9px] text-gray-400 font-semibold uppercase">Courses</span>
                            </div>
                        </div>

                        {{-- Unlocked Badges --}}
                        <div class="space-y-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white flex items-center gap-1">
                                <x-heroicon-s-trophy class="w-3.5 h-3.5 text-amber-500" />
                                <span>{{ 'Earned Badges & Accolades' }} ({{ count($profileUser['badges']) }})</span>
                            </h4>
                            @if (count($profileUser['badges']) > 0)
                                <div class="space-y-1.5">
                                    @foreach ($profileUser['badges'] as $badge)
                                        <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 font-bold text-gray-900 dark:text-white">
                                                    <span>⭐</span>
                                                    <span>{{ $badge['name'] }}</span>
                                                </div>
                                                @if (!empty($badge['description']))
                                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $badge['description'] }}</p>
                                                @endif
                                            </div>
                                            @if (($badge['xp_reward'] ?? 0) > 0)
                                                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 shrink-0">+{{ $badge['xp_reward'] }} XP</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-xs text-gray-400 italic">No badges unlocked yet.</p>
                            @endif
                        </div>

                        {{-- Recent XP Activity --}}
                        @if (!empty($profileUser['recent_transactions']))
                            <div class="space-y-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-900 dark:text-white flex items-center gap-1">
                                    <x-heroicon-s-clock class="w-3.5 h-3.5 text-gray-400" />
                                    <span>{{ 'Recent XP & Point Earnings' }}</span>
                                </h4>
                                <div class="space-y-1.5">
                                    @foreach ($profileUser['recent_transactions'] as $tx)
                                        <div class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2 text-xs">
                                            <div class="min-w-0 flex-1">
                                                <span class="font-bold text-gray-900 dark:text-white block truncate">{{ $tx['description'] }}</span>
                                                <span class="text-[10px] text-gray-400">{{ $tx['created_at'] }}</span>
                                            </div>
                                            @if (($tx['amount_xp'] ?? 0) > 0)
                                                <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 shrink-0">+{{ number_format($tx['amount_xp']) }} XP</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Friendship Actions if not self --}}
                        @if (! $profileUser['is_self'])
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-800 flex justify-center">
                                @if ($profileUser['friendship']['state'] === 'friends')
                                    <span class="text-xs font-bold text-[#008069] dark:text-emerald-400 inline-flex items-center gap-1">
                                        <x-heroicon-s-check-circle class="w-4 h-4" />
                                        <span>Connected Friends</span>
                                    </span>
                                @elseif ($profileUser['friendship']['state'] === 'sent')
                                    <button type="button" wire:click="removeFriend({{ $profileUser['id'] }})" class="px-4 py-1.5 rounded-lg text-xs font-semibold border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                        Cancel Friend Request
                                    </button>
                                @elseif ($profileUser['friendship']['state'] === 'incoming')
                                    <div class="flex items-center gap-2">
                                        <button type="button" wire:click="acceptRequest({{ $profileUser['friendship']['friendship_id'] }})" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-[#008069] text-white hover:bg-[#006e5a] cursor-pointer">
                                            Accept Request
                                        </button>
                                        <button type="button" wire:click="declineRequest({{ $profileUser['friendship']['friendship_id'] }})" class="px-3 py-1.5 rounded-lg text-xs font-medium border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                                            Decline
                                        </button>
                                    </div>
                                @else
                                    <button type="button" wire:click="sendRequest({{ $profileUser['id'] }})" class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-[#008069] text-white hover:bg-[#006e5a] inline-flex items-center gap-1 cursor-pointer">
                                        <x-heroicon-s-user-plus class="w-4 h-4" />
                                        <span>Add Friend</span>
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
