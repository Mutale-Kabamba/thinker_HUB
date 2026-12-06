<div class="public-layout hub-public bg-white text-slate-900 font-sans antialiased min-h-screen">
    @include('partials.public-header')

    <main class="overflow-x-clip">
        {{-- Full-Bleed Dark Purple Hero & Search Header --}}
        <section class="hub-dark-hero w-full py-12 sm:py-16 text-center text-white">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="text-xs font-extrabold uppercase tracking-[0.2em]" style="color: #fb923c;">Knowledge &amp; Opportunities Hub</p>

                <h1 class="mt-3 text-3xl font-extrabold text-white sm:text-5xl leading-tight">
                    Tips, Insights &amp; <span style="color: #fb923c;">Opportunities</span>
                </h1>
                <p class="mx-auto mt-3.5 max-w-2xl text-purple-100/85 text-xs sm:text-sm leading-relaxed">
                    Discover practical tech tips, career opportunities, short articles, and curated video tutorials from our mentors.
                </p>

                {{-- Direct Full-Width Pill Search Input --}}
                <div class="mx-auto mt-7 max-w-xl relative">
                    <i class="fa-solid fa-magnifying-glass text-xs pointer-events-none absolute left-4 top-1/2 -translate-y-1/2" style="color: #3b0764;"></i>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Search by keywords, job role, tech stack, or topic..."
                        class="w-full rounded-full border border-white/20 bg-white/95 pl-10 pr-10 py-3 text-xs sm:text-sm font-medium text-slate-900 placeholder-slate-400 focus:bg-white focus:border-orange-400 focus:outline-none transition"
                    >
                    @if ($search !== '')
                        <button
                            wire:click="resetSearch"
                            type="button"
                            class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 transition-colors p-1 cursor-pointer"
                            title="Clear search"
                        >
                            <i class="fa-solid fa-circle-xmark text-base"></i>
                        </button>
                    @endif
                </div>

                {{-- Direct Action Buttons --}}
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <button
                        wire:click="openTrackModal"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-full border border-emerald-400/50 bg-emerald-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-emerald-500 transition cursor-pointer whitespace-nowrap"
                    >
                        <i class="fa-solid fa-magnifying-glass-chart"></i> Track Application
                    </button>

                    @auth
                        <button
                            wire:click="openSubmitModal"
                            type="button"
                            class="et-btn-orange inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold cursor-pointer whitespace-nowrap"
                        >
                            <i class="fa-solid fa-plus"></i> Submit Resource
                        </button>
                    @else
                        <button
                            wire:click="openRegisterModal"
                            type="button"
                            class="et-btn-orange inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold cursor-pointer whitespace-nowrap"
                        >
                            <i class="fa-solid fa-user-plus"></i> Register to Submit
                        </button>
                    @endauth
                </div>

                {{-- Notice Banner --}}
                @if ($submitNoticeMessage)
                    <div class="mx-auto mt-6 max-w-xl p-4 bg-emerald-50 border border-emerald-200 rounded-2xl text-emerald-800 text-xs font-semibold flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                            <span>{{ $submitNoticeMessage }}</span>
                        </div>
                        <button wire:click="$set('submitNoticeMessage', null)" type="button" class="text-emerald-600 hover:text-emerald-900">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif
            </div>
        </section>

        {{-- Filters Section --}}
        <section class="border-b border-slate-200/80 bg-white/95 backdrop-blur-md sticky top-[57px] z-30">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-3 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                {{-- Type Filter Pills --}}
                <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 md:pb-0">
                    <button
                        wire:click="selectType('all')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'all' ? 'bg-[#3b0764] text-white' : 'bg-slate-100/90 text-slate-700 hover:bg-slate-200' }}"
                    >
                        <i class="fa-solid fa-border-all text-[11px]"></i> All
                    </button>
                    <button
                        wire:click="selectType('video')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'video' ? 'bg-rose-600 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-rose-50 hover:text-rose-700' }}"
                    >
                        <i class="fa-solid fa-video text-[11px]"></i> Videos
                    </button>
                    <button
                        wire:click="selectType('tip_trick')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'tip_trick' ? 'bg-teal-700 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-teal-50 hover:text-teal-700' }}"
                    >
                        <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i> Tips &amp; Tricks
                    </button>
                    <button
                        wire:click="selectType('blog')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'blog' ? 'bg-indigo-700 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700' }}"
                    >
                        <i class="fa-solid fa-newspaper text-[11px]"></i> Short Blogs
                    </button>
                    <button
                        wire:click="selectType('opportunity')"
                        type="button"
                        class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 flex items-center gap-1.5 cursor-pointer {{ $type === 'opportunity' ? 'bg-emerald-700 text-white shadow-2xs' : 'bg-slate-100/90 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700' }}"
                    >
                        <i class="fa-solid fa-briefcase text-[11px]"></i> Opportunities
                    </button>
                </div>

                {{-- Category Filter & Reset --}}
                <div class="flex items-center gap-3 shrink-0">
                    <select
                        wire:model.live="category"
                        class="rounded-full bg-slate-100 border border-slate-200 px-3.5 py-1.5 text-xs font-bold text-slate-700 focus:ring-2 focus:ring-teal-500 cursor-pointer"
                    >
                        <option value="all">All Categories</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>

                    @if ($search !== '' || $type !== 'all' || $category !== 'all')
                        <button
                            wire:click="resetFilters"
                            type="button"
                            class="text-xs font-bold text-rose-600 hover:text-rose-700 underline underline-offset-2 flex items-center gap-1 transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </button>
                    @endif
                </div>
            </div>
        </section>

        {{-- Posts Listing Grid --}}
        <section class="py-10 lg:py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                {{-- Result Count Header --}}
                <div class="mb-6 flex items-center justify-between">
                    <p class="text-xs sm:text-sm font-semibold text-slate-500">
                        Showing <span class="font-bold text-slate-900">{{ $posts->total() }}</span> {{ Str::plural('resource', $posts->total()) }}
                        @if ($type !== 'all')
                            for <span class="font-bold text-slate-900">{{ App\Models\HubPost::TYPES[$type] ?? ucfirst($type) }}</span>
                        @endif
                        @if ($category !== 'all')
                            in <span class="font-bold text-[#7c3aed]">{{ $category }}</span>
                        @endif
                    </p>
                </div>

                @if ($posts->count() > 0)
                    <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($posts as $post)
                            @include('partials.hub-post-card', [
                                'post' => $post,
                                'openVideoDirect' => true,
                            ])
                        @endforeach
                    </div>

                    {{-- Pagination Links --}}
                    <div class="mt-12">
                        {{ $posts->links() }}
                    </div>

                @else
                    {{-- Empty State --}}
                    <div class="py-20 text-center border-2 border-dashed border-slate-200 rounded-[3rem] bg-white">
                        <div class="bg-teal-50 w-20 h-20 rounded-full flex items-center justify-center mx-auto border border-teal-200 mb-4">
                            <i class="fa-solid fa-folder-open text-teal-600 text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900">No resources found</h3>
                        <p class="text-slate-500 text-sm mt-1 max-w-sm mx-auto">
                            We couldn't find any resources matching your selected search or filters.
                        </p>
                        <button
                            wire:click="resetFilters"
                            type="button"
                            class="mt-6 inline-flex items-center gap-2 rounded-full bg-[#3b0764] px-6 py-2.5 text-xs font-bold text-white transition hover:bg-[#2e1065]"
                        >
                            <i class="fa-solid fa-rotate-left"></i> Reset All Filters
                        </button>
                    </div>
                @endif

            </div>
        </section>
    </main>

    {{-- Dynamic Adaptive Submit Resource Modal with Media Attachment Support --}}
    @if ($showSubmitModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6"
            wire:click.self="closeSubmitModal"
            @keydown.escape.window="$wire.closeSubmitModal()"
        >
            <div class="bg-white w-full max-w-2xl rounded-[2.5rem] overflow-hidden relative max-h-[90vh] flex flex-col border border-slate-200">
                <div class="p-6 sm:p-8 text-white relative shrink-0" style="background: linear-gradient(135deg, #1b083b 0%, #2e1065 55%, #130529 100%);">
                    <button
                        wire:click="closeSubmitModal"
                        type="button"
                        class="absolute top-6 right-6 text-slate-300 hover:text-white bg-white/10 hover:bg-white/20 w-9 h-9 rounded-full flex items-center justify-center transition"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                    <span class="bg-amber-400 text-[#1b083b] text-[10px] font-extrabold uppercase tracking-wider px-3 py-1 rounded-full">
                        Community Submission
                    </span>
                    <h2 class="text-2xl font-black text-white mt-2">Submit Resource or Opportunity</h2>
                    <p class="text-xs text-slate-300 mt-1">
                        @if (auth()->user()?->isAdmin())
                            Publish directly to the Knowledge &amp; Opportunities Hub.
                        @else
                            Submissions are reviewed by an Admin before going live.
                        @endif
                    </p>

                    {{-- Role-Based Dynamic Type Switcher Tabs --}}
                    <div class="mt-6 flex items-center gap-1.5 overflow-x-auto no-scrollbar bg-white/10 p-1.5 rounded-full border border-white/15">
                        @if (auth()->user()?->canSubmitType('tip_trick'))
                            <button
                                type="button"
                                wire:click="setSubmitType('tip_trick')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'tip_trick' ? 'bg-teal-500 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-wand-magic-sparkles mr-1"></i> Tip / Trick (Researcher)
                            </button>
                        @endif

                        @if (auth()->user()?->canSubmitType('blog'))
                            <button
                                type="button"
                                wire:click="setSubmitType('blog')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'blog' ? 'bg-indigo-600 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-newspaper mr-1"></i> Short Blog (Blogger)
                            </button>
                        @endif

                        @if (auth()->user()?->canSubmitType('opportunity'))
                            <button
                                type="button"
                                wire:click="setSubmitType('opportunity')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'opportunity' ? 'bg-emerald-500 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-briefcase mr-1"></i> Opportunity (Employer)
                            </button>
                        @endif

                        @if (auth()->user()?->canSubmitType('video'))
                            <button
                                type="button"
                                wire:click="setSubmitType('video')"
                                class="px-4 py-1.5 rounded-full text-xs font-bold transition-all shrink-0 {{ $submitType === 'video' ? 'bg-rose-600 text-white' : 'text-slate-200 hover:text-white' }}"
                            >
                                <i class="fa-solid fa-video mr-1"></i> Video
                            </button>
                        @endif
                    </div>
                </div>

                <form wire:submit.prevent="submitResource" class="p-6 sm:p-8 overflow-y-auto grow space-y-5">
                    {{-- Common Title --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Title *</label>
                        <input
                            type="text"
                            wire:model="submitTitle"
                            placeholder="e.g. Mastering Flexbox Alignment or Senior Developer Role..."
                            class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            required
                        >
                        @error('submitTitle') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    @if ($submitType === 'opportunity')
                        {{-- Opportunity Specific Adaptive Fields --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Organization / Host *</label>
                                <input
                                    type="text"
                                    wire:model="submitProvider"
                                    placeholder="e.g. Thinker HUB, Google, Remote Co..."
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                    required
                                >
                                @error('submitProvider') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Opportunity Type *</label>
                                <select
                                    wire:model="submitOpportunityType"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                                    <option value="Job">Job</option>
                                    <option value="Hackathon">Hackathon</option>
                                    <option value="Internship">Internship</option>
                                    <option value="Scholarship">Scholarship</option>
                                    <option value="Promo Code">Promo Code</option>
                                    <option value="Event">Event</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Location</label>
                                <input
                                    type="text"
                                    wire:model="submitLocation"
                                    placeholder="e.g. Remote, Lusaka Zambia, Hybrid"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Compensation / Prize</label>
                                <input
                                    type="text"
                                    wire:model="submitCompensation"
                                    placeholder="e.g. $1,500/mo, $5,000 Prize, Free"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Application Link</label>
                                <input
                                    type="url"
                                    wire:model="submitOpportunityLink"
                                    placeholder="https://company.com/careers/apply"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Application Deadline</label>
                                <input
                                    type="date"
                                    wire:model="submitOpportunityDeadline"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Requirements (One per line)</label>
                            <textarea
                                wire:model="submitRequirements"
                                rows="3"
                                placeholder="3+ years Laravel experience&#10;Strong Tailwind CSS skills..."
                                class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            ></textarea>
                        </div>

                    @else
                        {{-- Tip/Trick, Blog, Video Fields --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Category / Track *</label>
                                <input
                                    type="text"
                                    wire:model="submitCategory"
                                    placeholder="e.g. Programming, Design, Career"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                    required
                                >
                            </div>

                            @if ($submitType === 'video')
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">YouTube URL *</label>
                                    <input
                                        type="url"
                                        wire:model="submitYoutubeUrl"
                                        placeholder="https://www.youtube.com/watch?v=..."
                                        class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                    >
                                </div>
                            @endif
                        </div>

                        @if ($submitType === 'tip_trick')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Code Snippet (Optional)</label>
                                <textarea
                                wire:model="submitCodeSnippet"
                                rows="3"
                                placeholder="Paste your code snippet here..."
                                class="w-full font-mono text-xs rounded-xl bg-slate-900 text-teal-300 border border-slate-800 px-4 py-2.5 focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            ></textarea>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Pro Tip / Quick Takeaway</label>
                                <textarea
                                    wire:model="submitProTip"
                                    rows="2"
                                    placeholder="e.g. Always clear cache after updating environment variables!"
                                    class="w-full rounded-xl bg-amber-50/60 border border-amber-200 px-4 py-2 text-xs font-medium text-amber-900 focus:bg-white focus:ring-2 focus:ring-amber-500 focus:outline-none"
                                ></textarea>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Summary / Excerpt</label>
                            <textarea
                                wire:model="submitExcerpt"
                                rows="2"
                                placeholder="Short overview displayed on resource cards..."
                                class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                            ></textarea>
                        </div>

                        @if ($submitType === 'blog' || $submitType === 'tip_trick')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">Full Article / Content</label>
                                <textarea
                                    wire:model="submitContent"
                                    rows="4"
                                    placeholder="Write your complete article or detailed tip walkthrough..."
                                    class="w-full rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:ring-2 focus:ring-teal-500 focus:outline-none"
                                ></textarea>
                            </div>
                        @endif
                    @endif

                    {{-- Multi-Format Media Upload Component --}}
                    <div class="rounded-2xl border-2 border-dashed border-slate-200 p-4 bg-slate-50/70 text-center">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1 cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up text-teal-600 text-lg mr-1"></i> Attach Files (Any format — PDF, Word, ZIP, RAR, Image, Video, etc.)
                        </label>
                        <p class="text-[11px] text-slate-500 mb-2">Upload up to 5 files of any type (Up to 50MB per file)</p>
                        <input
                            type="file"
                            wire:model="submitFiles"
                            multiple
                            class="block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 cursor-pointer"
                        >
                        @error('submitFiles') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        @error('submitFiles.*') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror

                        <div wire:loading wire:target="submitFiles" class="mt-2 text-xs text-teal-600 font-semibold flex items-center justify-center gap-1">
                            <i class="fa-solid fa-spinner fa-spin"></i> Uploading files...
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button
                            wire:click="closeSubmitModal"
                            type="button"
                            class="px-5 py-2.5 rounded-full bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-6 py-2.5 rounded-full bg-[#3b0764] text-white text-xs font-bold hover:bg-[#2e1065] transition flex items-center gap-1.5"
                        >
                            <i class="fa-solid fa-paperplane text-[11px]"></i> Submit Resource
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Contributor Registration Modal --}}
    @if ($showRegisterModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/80 backdrop-blur-md flex items-center justify-center p-4 sm:p-6 lg:p-8"
            wire:click.self="closeRegisterModal"
            @keydown.escape.window="$wire.closeRegisterModal()"
        >
            <div class="bg-white w-full max-w-2xl rounded-3xl overflow-hidden relative border border-slate-200 transform transition-all duration-300">
                
                {{-- Header --}}
                <div class="px-6 py-6 sm:px-10 sm:py-8 text-white relative overflow-hidden" style="background: linear-gradient(135deg, #1b083b 0%, #2e1065 55%, #130529 100%);">
                    <div class="absolute -top-10 -right-10 w-40 h-40 bg-teal-500/10 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="relative z-10 flex items-start justify-between gap-4">
                        <div class="space-y-1.5">
                            <span class="inline-block text-[10px] font-extrabold uppercase tracking-widest text-yellow-400 bg-yellow-400/15 px-3.5 py-1 rounded-full border border-yellow-400/30">
                                Contributor Signup
                            </span>
                            <h3 class="text-xl sm:text-2xl font-black text-white tracking-tight pt-1">
                                Register to Publish Resources
                            </h3>
                            <p class="text-xs sm:text-sm text-slate-300 font-medium">
                                Join our network to publish blogs, research tips, or job opportunities.
                            </p>
                        </div>
                        <button
                            wire:click="closeRegisterModal"
                            type="button"
                            class="text-white/70 hover:text-white bg-white/10 hover:bg-white/20 w-9 h-9 rounded-full flex items-center justify-center transition-all shrink-0 mt-0.5"
                            aria-label="Close modal"
                        >
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>
                </div>

                <form wire:submit.prevent="registerContributor" class="p-6 sm:p-10 space-y-6 max-h-[80vh] overflow-y-auto">
                    
                    {{-- 🌟 1. CHECK & PULL EXISTING STUDENT / INSTRUCTOR DETAILS --}}
                    <div class="rounded-2xl border border-teal-200/90 bg-gradient-to-br from-teal-50/70 via-emerald-50/40 to-slate-50 p-5 sm:p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-teal-100/90">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-xl bg-[#3b0764] text-amber-300 flex items-center justify-center text-sm shrink-0">
                                    <i class="fa-solid fa-id-card-clip"></i>
                                </span>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-900">
                                        Already an Instructor or Student?
                                    </h4>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Pull your profile, contact details, and social links automatically.
                                    </p>
                                </div>
                            </div>
                            @if ($existingUserRole)
                                <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-bold text-emerald-800 bg-emerald-100/90 px-3 py-1 rounded-full border border-emerald-300">
                                    <i class="fa-solid fa-circle-check text-emerald-600"></i> {{ $existingUserRole }} Account Linked
                                </span>
                            @endif
                        </div>

                        <div class="mt-4 space-y-3">
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <div class="relative flex-1">
                                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="fa-solid fa-envelope text-sm"></i>
                                    </div>
                                    <input
                                        type="email"
                                        wire:model="lookupEmail"
                                        wire:keydown.enter.prevent="checkAndPullDetails"
                                        placeholder="Enter your registered email address (e.g. thinker.net01@gmail.com)..."
                                        class="w-full rounded-xl bg-white border border-teal-200/90 pl-11 pr-4 py-2.5 text-xs sm:text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 focus:outline-none transition-all"
                                    >
                                </div>
                                <button
                                    type="button"
                                    wire:click="checkAndPullDetails"
                                    class="px-5 py-2.5 rounded-xl bg-[#3b0764] hover:bg-[#2e1065] text-white text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2 shrink-0 cursor-pointer active:scale-98"
                                >
                                    <span wire:loading.remove wire:target="checkAndPullDetails" class="inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-magnifying-glass text-xs"></i> Check &amp; Pull Details
                                    </span>
                                    <span wire:loading wire:target="checkAndPullDetails" class="inline-flex items-center gap-1.5">
                                        <i class="fa-solid fa-spinner fa-spin text-xs"></i> Checking...
                                    </span>
                                </button>
                            </div>

                            {{-- Status / Feedback Alert Banner --}}
                            @if ($lookupMessage)
                                <div class="p-3.5 rounded-xl text-xs font-medium flex items-start gap-2.5 {{ $lookupStatus === 'success' ? 'bg-emerald-50 text-emerald-900 border border-emerald-300' : 'bg-rose-50 text-rose-900 border border-rose-200' }}">
                                    <div class="w-5 h-5 rounded-full {{ $lookupStatus === 'success' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600' }} flex items-center justify-center shrink-0 mt-0.5 text-xs">
                                        <i class="fa-solid {{ $lookupStatus === 'success' ? 'fa-check' : 'fa-exclamation' }}"></i>
                                    </div>
                                    <span class="leading-relaxed flex-1">{{ $lookupMessage }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Personal Information --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">Full Name <span class="text-rose-500">*</span></label>
                            <input
                                type="text"
                                wire:model="regName"
                                placeholder="John Doe"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                required
                            >
                            @error('regName') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">Email Address <span class="text-rose-500">*</span></label>
                            <input
                                type="email"
                                wire:model="regEmail"
                                placeholder="john@example.com"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                required
                            >
                            @error('regEmail') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    {{-- Role & Specialty --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Role / Specialization <span class="text-rose-500">*</span></label>
                        <select
                            wire:model.live="regRole"
                            class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-semibold text-slate-900 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200 cursor-pointer"
                        >
                            <option value="blogger">Blogger (Short Blogs &amp; Tech Articles)</option>
                            <option value="researcher">Researcher (Tips, Tricks &amp; Code Walkthroughs)</option>
                            <option value="employer">Employer (Opportunities &amp; Job Postings)</option>
                        </select>
                        <p class="text-xs text-slate-500 mt-2 leading-relaxed">Select your specialty. All contributor registrations require admin approval before posts go live.</p>
                        @error('regRole') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        @if ($regRole === 'employer')
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">Company / Organization <span class="text-rose-500">*</span></label>
                                <input
                                    type="text"
                                    wire:model="regCompany"
                                    placeholder="e.g. Thinker HUB"
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                                @error('regCompany') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div class="{{ $regRole === 'employer' ? '' : 'sm:col-span-2' }}">
                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                Technical Specialty <span class="text-rose-500">*</span>
                            </label>
                            <select
                                wire:model.live="regSpecialty"
                                class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-semibold text-slate-900 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200 cursor-pointer"
                                required
                            >
                                <option value="">-- Select Technical Specialty --</option>
                                @foreach ($this->specialtyOptions as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
                                Suggested specialties tailored dynamically for {{ match($regRole) { 'blogger' => 'Bloggers', 'researcher' => 'Researchers', 'employer' => 'Employers', default => 'Contributors' } }}.
                            </p>
                            @error('regSpecialty') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror

                            @if ($regSpecialty === 'Other / Custom Specialty')
                                <div class="mt-2.5">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Specify Your Custom Technical Specialty</label>
                                    <input
                                        type="text"
                                        wire:model="customSpecialty"
                                        placeholder="e.g. Distributed Systems, Bio-Informatics, Robotics, FinTech"
                                        class="w-full rounded-xl bg-white border border-teal-300 px-4 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 focus:outline-none transition-all"
                                        required
                                    >
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Bio --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Bio / Profile Summary</label>
                        <textarea
                            wire:model="regBio"
                            rows="3"
                            placeholder="Tell the community about your expertise, background, and what you plan to share..."
                            class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 p-4 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200 resize-none"
                        ></textarea>
                    </div>

                    {{-- Social & Contact Links --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">Social &amp; Contact Links</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">WhatsApp Phone / Link</label>
                                <input
                                    type="text"
                                    wire:model="regWhatsapp"
                                    placeholder="+260..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">LinkedIn URL</label>
                                <input
                                    type="url"
                                    wire:model="regLinkedinUrl"
                                    placeholder="https://linkedin.com/in/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Facebook URL</label>
                                <input
                                    type="url"
                                    wire:model="regFacebookUrl"
                                    placeholder="https://facebook.com/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">GitHub / Portfolio</label>
                                <input
                                    type="url"
                                    wire:model="regGithubUrl"
                                    placeholder="https://github.com/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Instagram URL</label>
                                <input
                                    type="url"
                                    wire:model="regInstagramUrl"
                                    placeholder="https://instagram.com/..."
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-3.5 py-2.5 text-xs font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Security / Password Section --}}
                    @if (! $existingUserId)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">
                                    Password <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="password"
                                    wire:model="regPassword"
                                    placeholder="••••••••"
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                    required
                                >
                                @error('regPassword') <span class="text-xs text-rose-600 mt-1.5 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-2">
                                    Confirm Password <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="password"
                                    wire:model="regPasswordConfirmation"
                                    placeholder="••••••••"
                                    class="w-full rounded-xl bg-slate-50/90 border border-slate-200/90 px-4 py-3 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/10 focus:outline-none transition-all duration-200"
                                    required
                                >
                            </div>
                        </div>
                    @else
                        <div class="rounded-2xl border border-teal-200/90 bg-gradient-to-br from-teal-50/80 via-emerald-50/50 to-slate-50 p-5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2.5 border-b border-teal-100/80">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-lg bg-[#7c3aed] text-yellow-400 flex items-center justify-center text-xs shrink-0">
                                        <i class="fa-solid fa-arrows-rotate"></i>
                                    </span>
                                    <h5 class="text-xs sm:text-sm font-bold text-slate-900">
                                        Single Sign-On &amp; Role Switching
                                    </h5>
                                </div>
                                <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-[11px] font-bold text-emerald-800 bg-emerald-100/90 px-2.5 py-0.5 rounded-full border border-emerald-300">
                                    <i class="fa-solid fa-lock text-[10px] text-emerald-600"></i> Same Password Used
                                </span>
                            </div>
                            <p class="text-xs text-slate-600 mt-2.5 leading-relaxed">
                                Your existing Thinker HUB password will be used for this profile. Once approved by Admin, you can switch smoothly between your roles in the portal without logging in separately.
                            </p>
                        </div>
                    @endif

                    {{-- Actions --}}
                    <div class="pt-6 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <span class="text-xs text-slate-500">
                            Already registered? <a href="{{ route('login') }}" class="text-teal-700 font-bold hover:underline">Log in</a>
                        </span>
                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <button
                                wire:click="closeRegisterModal"
                                type="button"
                                class="flex-1 sm:flex-none px-6 py-3 rounded-full bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition-colors"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="flex-1 sm:flex-none px-8 py-3 rounded-full bg-[#3b0764] text-white text-xs font-bold hover:bg-[#2e1065] transition-all duration-200 flex items-center justify-center gap-2"
                            >
                                <span wire:loading.remove wire:target="registerContributor">Register</span>
                                <span wire:loading wire:target="registerContributor" class="flex items-center gap-2">
                                    <i class="fa-solid fa-spinner fa-spin text-xs"></i> Processing...
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Video Player Modal --}}
    @if ($activeVideo)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/85 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6"
            wire:click.self="closeVideoModal"
            @keydown.escape.window="$wire.closeVideoModal()"
        >
            <div class="bg-white w-full max-w-4xl rounded-[2.5rem] overflow-hidden relative border border-slate-800">
                <div class="p-4 bg-slate-950 text-white flex items-center justify-between px-6">
                    <div class="flex items-center gap-2 truncate pr-4">
                        <span class="bg-rose-600 text-white text-[10px] font-bold uppercase tracking-wider px-3 py-1 rounded-full">
                            Video Tutorial
                        </span>
                        <h3 class="text-sm font-bold truncate text-slate-200">{{ $activeVideo->title }}</h3>
                    </div>
                    <button
                        wire:click="closeVideoModal"
                        type="button"
                        class="text-slate-400 hover:text-white bg-white/10 hover:bg-white/20 w-8 h-8 rounded-full flex items-center justify-center transition shrink-0"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                {{-- Responsive 16:9 Video Embed Container --}}
                <div class="relative aspect-video bg-black">
                    @if ($activeVideo->video_id)
                        <iframe
                            src="https://www.youtube-nocookie.com/embed/{{ $activeVideo->video_id }}?autoplay=1&enablejsapi=1&rel=0"
                            title="{{ $activeVideo->title }}"
                            class="w-full h-full"
                            frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                            allowfullscreen
                        ></iframe>
                    @else
                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 p-8 text-center">
                            <i class="fa-solid fa-triangle-exclamation text-4xl text-amber-400 mb-3"></i>
                            <p class="font-semibold text-white">Video unavailable</p>
                            <p class="text-xs mt-1">Direct link: <a href="{{ $activeVideo->youtube_url }}" target="_blank" class="text-teal-400 underline">{{ $activeVideo->youtube_url }}</a></p>
                        </div>
                    @endif
                </div>

                <div class="p-6 bg-white flex items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs font-bold text-rose-700 bg-rose-50 px-3 py-0.5 rounded-full border border-rose-100">
                                {{ $activeVideo->category }}
                            </span>
                            <span class="text-xs text-slate-400 font-medium">Published {{ $activeVideo->created_at->format('M j, Y') }}</span>
                        </div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $activeVideo->title }}</h2>
                    </div>

                    <a
                        href="{{ route('hub.show', $activeVideo->slug) }}"
                        class="inline-flex items-center gap-1 rounded-full bg-[#3b0764] px-4 py-2 text-xs font-bold text-white shrink-0 hover:bg-[#2e1065]"
                    >
                        Full Details <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- Colorful Modern Track Application Modal --}}
    @if ($showTrackModal)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4 sm:p-6"
            wire:click.self="closeTrackModal"
            @keydown.escape.window="$wire.closeTrackModal()"
        >
            <div class="bg-white w-full max-w-2xl rounded-3xl overflow-hidden relative max-h-[90vh] flex flex-col border border-purple-200">
                {{-- Gradient Banner Header --}}
                <div
                    class="px-6 py-5 text-white relative overflow-hidden shrink-0"
                    style="background: linear-gradient(135deg, #1e0b42 0%, #3b0764 55%, #065f46 100%);"
                >
                    <div class="pointer-events-none absolute -right-10 -top-10 w-36 h-36 rounded-full border border-white/15 bg-white/5"></div>
                    <div class="pointer-events-none absolute right-14 -bottom-8 w-24 h-24 rounded-full border border-white/10 bg-emerald-400/15"></div>

                    <div class="relative flex items-start justify-between gap-4">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 border border-white/25 px-3 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-200">
                                <i class="fa-solid fa-bolt"></i> Live Application Tracker
                            </span>
                            <h2 class="mt-2 text-xl sm:text-2xl font-extrabold text-white tracking-tight">
                                Track Your Job Application
                            </h2>
                            <p class="text-xs text-purple-100/90 mt-1">
                                Enter your confirmation reference code (e.g. <span class="font-mono font-bold text-amber-200">TH-2026-NRGQZS</span>) to view live review updates.
                            </p>
                        </div>

                        <button
                            wire:click="closeTrackModal"
                            type="button"
                            class="text-white/85 hover:text-white bg-white/15 hover:bg-white/25 border border-white/20 w-9 h-9 rounded-full flex items-center justify-center transition shrink-0 cursor-pointer"
                            aria-label="Close tracker"
                        >
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                {{-- Body --}}
                <div class="p-5 sm:p-6 overflow-y-auto space-y-5 bg-[#fbfaff]">
                    {{-- Lookup Bar Card --}}
                    <form wire:submit.prevent="lookupApplication" class="rounded-2xl border border-purple-200/80 bg-white p-3">
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <div class="relative flex-1">
                                <label for="hub-track-code-input" class="sr-only">Application Reference Code</label>
                                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-[#3b0764]">
                                    <i class="fa-solid fa-ticket text-sm"></i>
                                </span>
                                <input
                                    id="hub-track-code-input"
                                    type="text"
                                    wire:model="trackCode"
                                    placeholder="TH-2026-NRGQZS"
                                    class="w-full rounded-xl border border-purple-200 bg-purple-50/40 pl-10 pr-4 py-2.5 text-sm font-mono font-bold uppercase tracking-wider text-slate-900 placeholder-slate-400 focus:bg-white focus:border-[#3b0764] focus:outline-none"
                                >
                            </div>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-xs font-extrabold text-white transition cursor-pointer shrink-0 disabled:opacity-60"
                                style="background: linear-gradient(135deg, #2e1065 0%, #3b0764 55%, #065f46 100%);"
                            >
                                <span wire:loading.remove wire:target="lookupApplication">
                                    <i class="fa-solid fa-magnifying-glass mr-1"></i> Check Status
                                </span>
                                <span wire:loading wire:target="lookupApplication">
                                    Checking...
                                </span>
                            </button>
                        </div>
                    </form>

                    @if ($trackError)
                        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-800 flex items-start gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </span>
                            <span class="pt-0.5">{{ $trackError }}</span>
                        </div>
                    @endif

                    @if ($trackedApplication)
                        @php
                            $statusKey = (string) ($trackedApplication->status ?: 'submitted');
                            $statusLabel = \App\Models\HubOpportunityApplication::STATUSES[$statusKey] ?? \Illuminate\Support\Str::headline($statusKey);
                            $statusTheme = match ($statusKey) {
                                'under_review' => [
                                    'card' => 'border-amber-200 bg-amber-50/60',
                                    'badge' => 'bg-amber-500 text-white border-amber-600',
                                    'icon' => 'fa-solid fa-hourglass-half',
                                    'note' => 'Your application is actively being reviewed by the hiring team.',
                                ],
                                'shortlisted' => [
                                    'card' => 'border-purple-200 bg-purple-50/70',
                                    'badge' => 'bg-purple-700 text-white border-purple-800',
                                    'icon' => 'fa-solid fa-star',
                                    'note' => 'Great news! You have been shortlisted for the next stage.',
                                ],
                                'interview' => [
                                    'card' => 'border-purple-200 bg-purple-50/70',
                                    'badge' => 'bg-[#3b0764] text-white border-[#3b0764]',
                                    'icon' => 'fa-solid fa-calendar-check',
                                    'note' => $trackedApplication->formattedInterviewSchedule()
                                        ? 'You have been invited to an interview! Review your schedule, round details, and preparation notes below.'
                                        : 'You have reached the interview stage. Interview schedule details will appear here once finalized.',
                                ],
                                'accepted' => [
                                    'card' => 'border-emerald-200 bg-emerald-50/70',
                                    'badge' => 'bg-emerald-600 text-white border-emerald-700',
                                    'icon' => 'fa-solid fa-circle-check',
                                    'note' => 'Congratulations! Your application has been accepted.',
                                ],
                                'rejected' => [
                                    'card' => 'border-rose-200 bg-rose-50/70',
                                    'badge' => 'bg-rose-600 text-white border-rose-700',
                                    'icon' => 'fa-solid fa-circle-xmark',
                                    'note' => 'This application was not selected to move forward. Thank you for applying.',
                                ],
                                default => [
                                    'card' => 'border-sky-200 bg-sky-50/60',
                                    'badge' => 'bg-sky-700 text-white border-sky-800',
                                    'icon' => 'fa-solid fa-paper-plane',
                                    'note' => 'Received cleanly. Waiting for initial review by the employer.',
                                ],
                            };
                            $stepsOrder = ['submitted', 'under_review', 'shortlisted', 'interview', 'accepted'];
                            $currentStepIndex = array_search($statusKey, $stepsOrder, true);
                            $normalizedAnswers = $trackedApplication->normalizedAnswers();
                            $shortAnswers = array_values(array_filter($normalizedAnswers, fn (array $item): bool => ! $item['is_long']));
                            $longAnswers = array_values(array_filter($normalizedAnswers, fn (array $item): bool => $item['is_long']));
                            $documents = is_array($trackedApplication->documents) ? $trackedApplication->documents : [];
                            $interviewSchedule = $trackedApplication->formattedInterviewSchedule();
                        @endphp

                        <div class="space-y-4">
                            {{-- Colorful Hero Status Card --}}
                            <div class="rounded-2xl border p-4 sm:p-5 {{ $statusTheme['card'] }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-extrabold text-purple-900 bg-white border border-purple-200 px-2.5 py-0.5 rounded-lg">
                                                {{ $trackedApplication->reference_code }}
                                            </span>
                                            @if ($trackedApplication->post?->extra['opportunity_type'] ?? null)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-white/90 border border-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">
                                                    <i class="fa-solid fa-briefcase text-emerald-600 text-[9px]"></i>
                                                    {{ $trackedApplication->post->extra['opportunity_type'] }}
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="mt-2.5 text-lg sm:text-xl font-extrabold text-slate-900 leading-snug">
                                            {{ $trackedApplication->post?->title ?? 'Submitted Opportunity' }}
                                        </h3>

                                        @if ($trackedApplication->post)
                                            <p class="text-xs font-bold text-emerald-800 mt-1 flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center gap-1">
                                                    <i class="fa-solid fa-building text-emerald-600 text-[11px]"></i>
                                                    {{ $trackedApplication->post->extra['provider'] ?? 'Thinker HUB Employer' }}
                                                </span>
                                                @if (!empty($trackedApplication->post->extra['location']) || !empty($trackedApplication->post->extra['work_mode']))
                                                    <span class="text-slate-400 font-normal">&middot;</span>
                                                    <span class="text-slate-600 font-semibold">
                                                        {{ $trackedApplication->post->extra['location'] ?? $trackedApplication->post->extra['work_mode'] }}
                                                    </span>
                                                @endif
                                            </p>
                                        @endif
                                    </div>

                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-xs font-extrabold shrink-0 {{ $statusTheme['badge'] }}">
                                        <i class="{{ $statusTheme['icon'] }} text-[11px]"></i>
                                        {{ $statusLabel }}
                                    </span>
                                </div>

                                <p class="mt-3 text-xs font-medium text-slate-700 bg-white/80 border border-white rounded-xl px-3 py-2">
                                    {{ $statusTheme['note'] }}
                                </p>
                            </div>

                            {{-- Modern Connected Stage Stepper --}}
                            @if ($statusKey !== 'rejected')
                                <div class="rounded-2xl border border-slate-200 bg-white p-4">
                                    <div class="grid grid-cols-5 gap-2">
                                        @foreach ($stepsOrder as $idx => $stepKey)
                                            @php
                                                $isReached = $currentStepIndex !== false && $idx <= $currentStepIndex;
                                                $isCurrent = $currentStepIndex === $idx;
                                                $stepTitle = \App\Models\HubOpportunityApplication::STATUSES[$stepKey] ?? \Illuminate\Support\Str::headline($stepKey);
                                            @endphp
                                            <div class="flex flex-col items-center text-center">
                                                <div class="flex items-center w-full justify-center mb-1.5">
                                                    <span
                                                        class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-extrabold border {{ $isCurrent ? 'bg-purple-700 text-white border-purple-700' : ($isReached ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-100 text-slate-400 border-slate-200') }}"
                                                    >
                                                        @if ($isReached)
                                                            <i class="fa-solid fa-check text-[9px]"></i>
                                                        @else
                                                            {{ $idx + 1 }}
                                                        @endif
                                                    </span>
                                                </div>
                                                <div class="w-full h-1 rounded-full {{ $isCurrent ? 'bg-purple-600' : ($isReached ? 'bg-emerald-500' : 'bg-slate-200') }}"></div>
                                                <p class="mt-1.5 text-[10px] font-bold leading-tight {{ $isCurrent ? 'text-purple-800' : ($isReached ? 'text-emerald-800' : 'text-slate-400') }}">
                                                    {{ $stepTitle }}
                                                </p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- 2-Column Bento Cards: Applicant & Timeline --}}
                            <div class="grid sm:grid-cols-2 gap-3">
                                <div class="rounded-2xl border border-purple-200/80 bg-white p-4">
                                    <div class="flex items-center gap-2.5 mb-2.5">
                                        <span class="w-8 h-8 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-xs font-extrabold shrink-0">
                                            {{ strtoupper(substr($trackedApplication->applicant_name, 0, 1)) }}
                                        </span>
                                        <div>
                                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-purple-700">Applicant</p>
                                            <p class="text-sm font-extrabold text-slate-900 leading-tight">{{ $trackedApplication->applicant_name }}</p>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 flex items-center gap-1.5 truncate">
                                        <i class="fa-regular fa-envelope text-purple-500 text-[11px]"></i>
                                        <span class="truncate">{{ $trackedApplication->applicant_email }}</span>
                                    </p>
                                    @if ($trackedApplication->applicant_phone)
                                        <p class="text-xs text-slate-600 mt-1 flex items-center gap-1.5">
                                            <i class="fa-solid fa-phone text-purple-500 text-[10px]"></i>
                                            {{ $trackedApplication->applicant_phone }}
                                        </p>
                                    @endif
                                </div>

                                <div class="rounded-2xl border border-orange-200/80 bg-white p-4">
                                    <div class="flex items-center gap-2.5 mb-2.5">
                                        <span class="w-8 h-8 rounded-xl bg-orange-100 text-orange-700 flex items-center justify-center text-xs shrink-0">
                                            <i class="fa-regular fa-clock"></i>
                                        </span>
                                        <div>
                                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-orange-700">Activity Timeline</p>
                                            <p class="text-xs font-bold text-slate-900 leading-tight">Tracking History</p>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-700">
                                        <span class="font-bold text-slate-900">Submitted:</span>
                                        {{ $trackedApplication->created_at?->format('M j, Y · g:i A') }}
                                    </p>
                                    <p class="text-xs text-slate-700 mt-1">
                                        <span class="font-bold text-slate-900">Updated:</span>
                                        {{ ($trackedApplication->reviewed_at ?? $trackedApplication->updated_at)?->format('M j, Y · g:i A') }}
                                    </p>
                                </div>
                            </div>

                            @if ($statusKey === 'interview')
                                {{-- Interview Details Panel (replaces Submitted Details & Attached Documents at Interview stage) --}}
                                <div class="bg-white rounded-2xl border border-purple-200 overflow-hidden">
                                    <div class="px-4 py-3 border-b border-purple-200/80 bg-[#3b0764]/5 flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg bg-[#3b0764] text-white flex items-center justify-center text-[11px] shrink-0">
                                                <i class="fa-solid fa-calendar-check"></i>
                                            </span>
                                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#2e1065]">
                                                Interview Details &amp; Schedule
                                            </span>
                                        </div>

                                        @if ($interviewSchedule)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#3b0764] px-3 py-0.5 text-[10px] font-extrabold text-white">
                                                <i class="fa-solid fa-layer-group text-[9px]"></i>
                                                {{ $interviewSchedule['rounds_count'] }} {{ \Illuminate\Support\Str::plural('Interview Round', $interviewSchedule['rounds_count']) }}
                                            </span>
                                        @endif
                                    </div>

                                    @if ($interviewSchedule && !empty($interviewSchedule['rounds']))
                                        <div class="p-4 space-y-4">
                                            @foreach ($interviewSchedule['rounds'] as $round)
                                                @php
                                                    $roundNum = (int) ($round['round_number'] ?? ($loop->index + 1));
                                                    $totalRounds = (int) ($interviewSchedule['rounds_count'] ?? count($interviewSchedule['rounds']));
                                                    $isOnline = ($round['format_key'] ?? null) === 'online';
                                                    $isPhysical = ($round['format_key'] ?? null) === 'physical';
                                                    $roundCalendarUrl = $round['google_calendar_url'] ?? null;
                                                @endphp
                                                <div class="rounded-2xl border border-purple-200/90 bg-slate-50/40 overflow-hidden">
                                                    {{-- Round Header --}}
                                                    <div class="px-3.5 py-2.5 bg-purple-50/70 border-b border-purple-100 flex flex-wrap items-center justify-between gap-2">
                                                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                                                            <span class="inline-flex items-center gap-1 rounded-lg bg-[#3b0764] px-2.5 py-0.5 text-[10px] font-extrabold text-white shrink-0">
                                                                Round {{ $roundNum }} of {{ $totalRounds }}
                                                            </span>
                                                            @if (!empty($round['title']))
                                                                <span class="text-xs font-extrabold text-slate-900 truncate">
                                                                    {{ $round['title'] }}
                                                                </span>
                                                            @endif
                                                        </div>

                                                        <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                                            @if (!empty($round['interview_type_label']))
                                                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[10px] font-extrabold text-emerald-800">
                                                                    <i class="fa-solid fa-clipboard-check text-[9px]"></i>
                                                                    {{ $round['interview_type_label'] }}
                                                                </span>
                                                            @endif
                                                            @if (!empty($round['format_label']))
                                                                <span class="inline-flex items-center gap-1 rounded-full bg-purple-100 border border-purple-200 px-2.5 py-0.5 text-[10px] font-extrabold text-[#3b0764]">
                                                                    <i class="fa-solid {{ $isOnline ? 'fa-video' : 'fa-building' }} text-[9px]"></i>
                                                                    {{ $round['format_label'] }}@if ($isOnline && !empty($round['platform_label'])) &middot; {{ $round['platform_label'] }}@endif
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <div class="p-3.5 space-y-3 bg-white">
                                                        <div class="grid sm:grid-cols-2 gap-3">
                                                            @if (!empty($round['date_formatted']))
                                                                <div class="rounded-xl border border-purple-100 bg-purple-50/40 px-3.5 py-2.5">
                                                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-purple-700">Interview Date</p>
                                                                    <p class="mt-1 text-sm font-extrabold text-slate-900 flex items-center gap-1.5">
                                                                        <i class="fa-regular fa-calendar text-[#3b0764] text-xs"></i>
                                                                        <span>{{ $round['date_formatted'] }}</span>
                                                                    </p>
                                                                </div>
                                                            @endif

                                                            @if (!empty($round['time']))
                                                                <div class="rounded-xl border border-purple-100 bg-purple-50/40 px-3.5 py-2.5">
                                                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-purple-700">Time &amp; Timezone</p>
                                                                    <p class="mt-1 text-sm font-extrabold text-slate-900 flex items-center gap-1.5">
                                                                        <i class="fa-regular fa-clock text-[#3b0764] text-xs"></i>
                                                                        <span>{{ $round['time'] }}</span>
                                                                    </p>
                                                                </div>
                                                            @endif

                                                            @if ($isOnline)
                                                                @if (!empty($round['platform_label']) || !empty($round['meeting_link']))
                                                                    <div class="rounded-xl border border-purple-100 bg-slate-50/70 px-3.5 py-2.5 sm:col-span-2">
                                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Online Platform &amp; Meeting Link</p>
                                                                            @if (!empty($round['platform_label']))
                                                                                <span class="inline-flex items-center gap-1 rounded-full bg-purple-100 border border-purple-200 px-2.5 py-0.5 text-[10px] font-extrabold text-[#3b0764]">
                                                                                    <i class="fa-solid fa-laptop text-[9px]"></i>
                                                                                    {{ $round['platform_label'] }}
                                                                                </span>
                                                                            @endif
                                                                        </div>
                                                                        @if (!empty($round['meeting_link']))
                                                                            @if (!empty($round['is_meeting_url']))
                                                                                <a
                                                                                    href="{{ $round['meeting_link'] }}"
                                                                                    target="_blank"
                                                                                    rel="noopener noreferrer"
                                                                                    class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-[#3b0764] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#4c1d95] break-all transition"
                                                                                >
                                                                                    <i class="fa-solid fa-video text-[10px] shrink-0"></i>
                                                                                    <span>{{ $round['meeting_link'] }}</span>
                                                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px] shrink-0"></i>
                                                                                </a>
                                                                            @else
                                                                                <p class="mt-1 text-xs sm:text-sm font-bold text-slate-900">{{ $round['meeting_link'] }}</p>
                                                                            @endif
                                                                        @endif
                                                                    </div>
                                                                @endif
                                                            @else
                                                                @if (!empty($round['location']) || !empty($round['map_url']))
                                                                    <div class="rounded-xl border border-purple-100 bg-slate-50/70 px-3.5 py-2.5 sm:col-span-2">
                                                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                                                            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">
                                                                                Physical Location Address
                                                                            </p>
                                                                            @if (!empty($round['map_url']))
                                                                                <a
                                                                                    href="{{ $round['map_url'] }}"
                                                                                    target="_blank"
                                                                                    rel="noopener noreferrer"
                                                                                    class="inline-flex items-center gap-1.5 rounded-full bg-purple-100 border border-purple-200 px-2.5 py-0.5 text-[10px] font-extrabold text-[#3b0764] hover:bg-purple-200/70 transition"
                                                                                >
                                                                                    <i class="fa-solid fa-map-location-dot text-[10px]"></i>
                                                                                    <span>Open in Google Maps</span>
                                                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[9px]"></i>
                                                                                </a>
                                                                            @endif
                                                                        </div>

                                                                        @if (!empty($round['location']))
                                                                            <p class="mt-1 text-xs sm:text-sm font-bold text-slate-900 flex items-start gap-1.5">
                                                                                <i class="fa-solid fa-location-dot text-[#3b0764] text-xs mt-0.5 shrink-0"></i>
                                                                                <span>{{ $round['location'] }}</span>
                                                                            </p>
                                                                        @endif
                                                                    </div>
                                                                @endif
                                                            @endif

                                                            @if (!empty($round['contact']))
                                                                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 px-3.5 py-2.5 {{ !empty($round['contact_details']) ? '' : 'sm:col-span-2' }}">
                                                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Interviewer / Contact Person</p>
                                                                    <p class="mt-1 text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-1.5">
                                                                        <i class="fa-solid fa-user-tie text-purple-600 text-xs shrink-0"></i>
                                                                        <span>{{ $round['contact'] }}</span>
                                                                    </p>
                                                                </div>
                                                            @endif

                                                            @if (!empty($round['contact_details']))
                                                                @php
                                                                    $contactRaw = trim((string) $round['contact_details']);
                                                                    $isEmailContact = filter_var($contactRaw, FILTER_VALIDATE_EMAIL) !== false;
                                                                    $isPhoneContact = ! $isEmailContact && preg_match('/^\+?[0-9\s\-\(\)]{7,20}$/', $contactRaw) === 1;
                                                                @endphp
                                                                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 px-3.5 py-2.5 {{ !empty($round['contact']) ? '' : 'sm:col-span-2' }}">
                                                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Contact Details</p>
                                                                    @if ($isEmailContact)
                                                                        <a href="mailto:{{ $contactRaw }}" class="mt-1 text-xs sm:text-sm font-bold text-[#3b0764] hover:underline flex items-center gap-1.5 break-all">
                                                                            <i class="fa-regular fa-envelope text-purple-600 text-xs shrink-0"></i>
                                                                            <span>{{ $contactRaw }}</span>
                                                                        </a>
                                                                    @elseif ($isPhoneContact)
                                                                        <a href="tel:{{ preg_replace('/[^+\d]/', '', $contactRaw) }}" class="mt-1 text-xs sm:text-sm font-bold text-[#3b0764] hover:underline flex items-center gap-1.5">
                                                                            <i class="fa-solid fa-phone text-purple-600 text-xs shrink-0"></i>
                                                                            <span>{{ $contactRaw }}</span>
                                                                        </a>
                                                                    @else
                                                                        <p class="mt-1 text-xs sm:text-sm font-bold text-slate-900 flex items-center gap-1.5 break-words">
                                                                            <i class="fa-solid fa-address-book text-purple-600 text-xs shrink-0"></i>
                                                                            <span>{{ $contactRaw }}</span>
                                                                        </p>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                        </div>

                                                        @if (!empty($round['instructions']))
                                                            <div class="rounded-xl border-l-4 border-[#3b0764] bg-purple-50/50 border border-purple-100 px-4 py-3">
                                                                <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#3b0764] mb-1">
                                                                    Preparation &amp; Instructions
                                                                </p>
                                                                <p class="text-xs text-slate-800 whitespace-pre-line leading-relaxed font-medium">{{ $round['instructions'] }}</p>
                                                            </div>
                                                        @endif

                                                        @if ($roundCalendarUrl)
                                                            <div class="pt-3 border-t border-purple-100 flex flex-wrap items-center justify-between gap-2.5">
                                                                <p class="text-[11px] font-medium text-slate-500">
                                                                    Add {{ $totalRounds > 1 ? "Round {$roundNum}" : 'this interview' }} to Google Calendar with reminders.
                                                                </p>
                                                                <a
                                                                    href="{{ $roundCalendarUrl }}"
                                                                    target="_blank"
                                                                    rel="noopener noreferrer"
                                                                    class="inline-flex items-center gap-2 rounded-full bg-[#3b0764] px-4 py-2 text-xs font-extrabold text-white hover:bg-[#2e1065] transition shrink-0"
                                                                >
                                                                    <i class="fa-regular fa-calendar-plus text-xs"></i>
                                                                    <span>{{ $totalRounds > 1 ? "Sync Round {$roundNum} to Google Calendar" : 'Sync to Google Calendar' }}</span>
                                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px] opacity-80"></i>
                                                                </a>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <div class="p-4 text-xs text-slate-600 flex items-center gap-2.5">
                                            <span class="w-7 h-7 rounded-lg bg-purple-100 text-[#3b0764] flex items-center justify-center shrink-0">
                                                <i class="fa-regular fa-clock"></i>
                                            </span>
                                            <span class="font-medium">The hiring team has moved your application to the interview stage. Date, time, and joining details will appear here as soon as they are published.</span>
                                        </div>
                                    @endif
                                </div>
                            @else
                                {{-- Submitted Answers --}}
                                @if (count($normalizedAnswers) > 0)
                                    <div class="bg-white rounded-2xl border border-purple-200/80 overflow-hidden">
                                        <div class="px-4 py-2.5 border-b border-purple-100 bg-purple-50/70 flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-wider text-[#2e1065]">
                                                <i class="fa-solid fa-list-check text-[#3b0764] text-xs"></i>
                                                Submitted Application Details
                                            </span>
                                            <span class="rounded-full bg-white border border-purple-200 px-2 py-0.5 text-[10px] font-extrabold text-[#3b0764]">
                                                {{ count($normalizedAnswers) }} {{ \Illuminate\Support\Str::plural('field', count($normalizedAnswers)) }}
                                            </span>
                                        </div>

                                        <div class="p-4 space-y-3">
                                            @if (count($shortAnswers) > 0)
                                                <div class="grid sm:grid-cols-2 gap-3">
                                                    @foreach ($shortAnswers as $item)
                                                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 px-3.5 py-2.5">
                                                            <p class="text-[11px] font-bold text-slate-500 leading-snug">{{ $item['label'] }}</p>
                                                            @if ($item['is_boolean'])
                                                                <span class="mt-1.5 inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-extrabold {{ $item['bool_value'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-100 border-slate-200 text-slate-600' }}">
                                                                    <i class="fa-solid {{ $item['bool_value'] ? 'fa-check' : 'fa-minus' }} text-[9px]"></i>
                                                                    {{ $item['display'] }}
                                                                </span>
                                                            @elseif ($item['is_url'])
                                                                <a href="{{ $item['display'] }}" target="_blank" rel="noopener noreferrer" class="mt-1.5 inline-flex items-center gap-1.5 rounded-lg bg-purple-50 border border-purple-200 px-2.5 py-1 text-xs text-[#3b0764] hover:bg-purple-100 font-bold break-all transition">
                                                                    <span>{{ $item['display'] }}</span>
                                                                    <i class="fa-solid fa-arrow-up-right-from-square text-[10px] shrink-0"></i>
                                                                </a>
                                                            @else
                                                                <p class="mt-1 text-xs sm:text-sm font-bold text-slate-900 break-words">
                                                                    {{ $item['display'] !== '' ? $item['display'] : '—' }}
                                                                </p>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if (count($longAnswers) > 0)
                                                <div class="space-y-2.5">
                                                    @foreach ($longAnswers as $item)
                                                        <div class="rounded-xl border border-slate-200/80 border-l-4 border-l-[#3b0764] bg-slate-50/40 px-4 py-3 text-xs">
                                                            <p class="font-extrabold text-slate-700 text-[11px] uppercase tracking-wide mb-1.5">{{ $item['label'] }}</p>
                                                            <p class="text-slate-800 whitespace-pre-line font-medium leading-relaxed">{{ $item['display'] !== '' ? $item['display'] : '—' }}</p>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                {{-- Uploaded Documents Grid --}}
                                @if (count($documents) > 0)
                                    <div class="bg-white rounded-2xl border border-emerald-200/80 overflow-hidden">
                                        <div class="px-4 py-2.5 border-b border-emerald-100 bg-emerald-50/70 flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-wider text-emerald-900">
                                                <i class="fa-solid fa-paperclip text-emerald-600"></i>
                                                Attached Documents
                                            </span>
                                            <span class="rounded-full bg-white border border-emerald-200 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800">
                                                {{ count($documents) }} {{ \Illuminate\Support\Str::plural('file', count($documents)) }}
                                            </span>
                                        </div>
                                        <div class="p-3 grid sm:grid-cols-2 gap-2.5">
                                            @foreach ($documents as $doc)
                                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5 flex items-center justify-between gap-2.5 text-xs">
                                                    <div class="flex items-center gap-2.5 min-w-0">
                                                        <span class="w-8 h-8 rounded-lg bg-purple-100 text-[#3b0764] flex items-center justify-center shrink-0">
                                                            <i class="fa-regular fa-file-lines text-xs"></i>
                                                        </span>
                                                        <div class="min-w-0">
                                                            <p class="font-bold text-slate-900 truncate">{{ $doc['label'] ?? 'Document' }}</p>
                                                            <p class="text-[11px] text-slate-500 truncate">
                                                                {{ $doc['original_name'] ?? basename((string) ($doc['path'] ?? 'file')) }}
                                                                @if (!empty($doc['size']))
                                                                    &middot; {{ number_format(((int) $doc['size']) / 1024, 1) }} KB
                                                                @endif
                                                            </p>
                                                        </div>
                                                    </div>
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 border border-emerald-200 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800 shrink-0">
                                                        <i class="fa-solid fa-check"></i> Received
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endif

                            {{-- Footer Actions inside Result --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <button
                                    wire:click="resetTrackedApplication"
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-purple-200 bg-white px-4 py-2 text-xs font-bold text-purple-800 hover:bg-purple-50 transition cursor-pointer"
                                >
                                    <i class="fa-solid fa-rotate-left text-[10px]"></i> Check another code
                                </button>

                                @if ($trackedApplication->post && $trackedApplication->post->is_published)
                                    <a
                                        href="{{ route('hub.show', $trackedApplication->post->slug) }}"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-slate-900 px-5 py-2 text-xs font-bold text-white hover:bg-purple-700 transition"
                                    >
                                        View Job Posting <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @include('partials.public-footer')
    @include('partials.legal-modals')
</div>
