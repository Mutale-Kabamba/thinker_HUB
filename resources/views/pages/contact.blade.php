<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @include('partials.seo-meta', [
        'title' => 'Contact | think.er HUB',
        'description' => 'Contact think.er HUB for enrollment support, course guidance, and practical digital training information.',
        'keywords' => 'contact thinker hub, enrollment support, digital skills training',
        'type' => 'website',
    ])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.pwa-register')
</head>
<body class="public-layout hub-public bg-white text-slate-900 font-sans antialiased" x-data="{ mobileMenu: false }">

    @include('partials.public-header')

    <main class="overflow-x-clip">
        <section class="pt-6 sm:pt-10 pb-6 bg-white">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <div class="relative rounded-[2rem] sm:rounded-[2.5rem] border-2 px-6 sm:px-12 py-10 sm:py-14 text-center overflow-hidden" style="border-color: #ddd6fe; background: radial-gradient(650px 240px at 50% 0%, rgba(139, 92, 246, 0.06), transparent 70%), #ffffff;">
                    <svg class="pointer-events-none hidden sm:block absolute -top-5 -right-5 h-24 w-24" viewBox="0 0 120 120" fill="none" aria-hidden="true">
                        <path d="M22 20C22 63.0782 56.9218 98 100 98" stroke="#DDD6FE" stroke-width="22" stroke-linecap="round"/>
                    </svg>
                    <p class="text-xs font-extrabold uppercase tracking-[0.2em]" style="color: #f97316;">Get In Touch</p>
                    <h1 class="et-serif mt-3 text-3xl font-extrabold text-slate-900 sm:text-5xl">
                        Contact <span style="color: #7c3aed;">think.er HUB</span>
                    </h1>
                    <p class="mx-auto mt-3.5 max-w-2xl text-xs sm:text-sm text-slate-500 leading-relaxed">
                        Questions about enrollment, tracks, or platform access? Send us a message and we will reply quickly.
                    </p>
                </div>
            </div>
        </section>

        <section class="py-8 sm:py-12">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                <div class="rounded-3xl border border-purple-100 bg-white p-6 sm:p-8" style="box-shadow: 0 12px 32px -14px rgba(30, 27, 75, 0.08);">
                    <h2 class="et-serif text-xl sm:text-2xl font-extrabold text-slate-900">Send a Message</h2>
                    <p class="mt-1.5 text-xs sm:text-sm text-slate-500">Our team usually responds within one business day.</p>
                    @if (session('contact_success'))
                        <div class="mt-4 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            {{ session('contact_success') }}
                        </div>
                    @endif
                    @if ($errors->has('contact'))
                        <div class="mt-4 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                            {{ $errors->first('contact') }}
                        </div>
                    @endif
                    @if (session('contact_warning'))
                        <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            {{ session('contact_warning') }}
                        </div>
                    @endif
                    @php($rateLimitError = $errors->first() ?? null)
                    @if ($rateLimitError && Illuminate\Support\Str::contains(strtolower($rateLimitError), ['too many', '429', 'rate limit', 'throttle']))
                        <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                            Too many messages sent. Please wait a minute before trying again.
                        </div>
                    @endif
                    <form method="POST" action="{{ route('landing.contact.store') }}" class="mt-5 space-y-3.5">
                        @csrf
                        <input type="text" name="name" value="{{ old('name') }}" placeholder="Full name" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm focus:border-purple-500 focus:bg-white focus:ring-2 focus:ring-purple-500/20 focus:outline-none" required>
                        @error('name')
                            <p class="-mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email address" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm focus:border-purple-500 focus:bg-white focus:ring-2 focus:ring-purple-500/20 focus:outline-none" required>
                        @error('email')
                            <p class="-mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        <div x-data="{ selectedSubject: '{{ old('subject', 'General Inquiry') }}' }" class="space-y-3">
                            <select name="subject" x-model="selectedSubject" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm focus:border-purple-500 focus:bg-white focus:ring-2 focus:ring-purple-500/20 focus:outline-none" required>
                                <option value="General Inquiry">General Inquiry</option>
                                <option value="Enrollment Support">Enrollment Support</option>
                                <option value="Course Guidance">Course Guidance</option>
                                <option value="Technical Support">Technical Support</option>
                                <option value="Partnership Opportunity">Partnership Opportunity</option>
                                <option value="Other">Other (type custom subject)</option>
                            </select>
                            <input
                                type="text"
                                name="custom_subject"
                                value="{{ old('custom_subject') }}"
                                x-bind:required="selectedSubject === 'Other'"
                                x-show="selectedSubject === 'Other'"
                                x-transition
                                placeholder="Type your custom subject"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm focus:border-purple-500 focus:bg-white focus:ring-2 focus:ring-purple-500/20 focus:outline-none"
                            >
                        </div>
                        @error('subject')
                            <p class="-mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('custom_subject')
                            <p class="-mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        <textarea name="message" placeholder="How can we help?" rows="4" class="w-full rounded-xl border border-slate-200 bg-slate-50/50 px-4 py-2.5 text-sm focus:border-purple-500 focus:bg-white focus:ring-2 focus:ring-purple-500/20 focus:outline-none" required>{{ old('message') }}</textarea>
                        @error('message')
                            <p class="-mt-2 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="et-btn-purple inline-flex items-center gap-2 px-7 py-3.5 text-xs sm:text-sm font-bold cursor-pointer">
                            <span>Send Message</span>
                            <i class="fa-solid fa-paper-plane text-xs"></i>
                        </button>
                    </form>
                </div>

                <div class="rounded-3xl border border-purple-100 p-6 sm:p-8 flex flex-col justify-between" style="background-color: #f9f8fe;">
                    <div>
                        <h3 class="et-serif text-lg sm:text-xl font-extrabold text-slate-900">Direct Contact Details</h3>
                        <div class="mt-4 space-y-3 text-sm text-slate-600">
                            <p class="flex items-center gap-2.5">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-white text-xs" style="background-color: #f97316;"><i class="fa-solid fa-phone"></i></span>
                                <span><strong class="text-slate-800">Phone:</strong> <button type="button" @click="$dispatch('open-contact')" class="ml-1 font-bold underline-offset-2 hover:underline cursor-pointer" style="color: #7c3aed;">+260 772 640 546</button></span>
                            </p>
                            <p class="flex items-center gap-2.5">
                                <span class="inline-flex h-8 w-8 items-center justify-center rounded-full text-white text-xs" style="background-color: #7c3aed;"><i class="fa-solid fa-envelope"></i></span>
                                <span><strong class="text-slate-800">Email:</strong> <a href="mailto:thinkerhub@oristudiozm.com" class="font-bold underline-offset-2 hover:underline" style="color: #7c3aed;">thinkerhub@oristudiozm.com</a></span>
                            </p>
                            <p class="flex items-start gap-2.5">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-white text-xs mt-0.5" style="background-color: #10b981;"><i class="fa-solid fa-location-dot"></i></span>
                                <span><strong class="text-slate-800">Address:</strong> 10A Off Natwange Street, Airport, Livingstone, Zambia</span>
                            </p>
                        </div>
                        <div class="mt-5 flex items-center justify-start gap-3">
                            <a href="#" class="h-9 w-9 rounded-full border border-purple-200 bg-white flex items-center justify-center transition hover:bg-purple-600 hover:text-white" style="color: #7c3aed;" aria-label="Facebook"><i class="fa-brands fa-facebook-f text-xs"></i></a>
                            <a href="#" class="h-9 w-9 rounded-full border border-purple-200 bg-white flex items-center justify-center transition hover:bg-purple-600 hover:text-white" style="color: #7c3aed;" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in text-xs"></i></a>
                            <a href="#" class="h-9 w-9 rounded-full border border-purple-200 bg-white flex items-center justify-center transition hover:bg-purple-600 hover:text-white" style="color: #7c3aed;" aria-label="YouTube"><i class="fa-brands fa-youtube text-xs"></i></a>
                        </div>
                    </div>

                    <div class="mt-6">
                        <div class="overflow-hidden rounded-2xl border border-purple-100 bg-white shadow-xs">
                            <iframe
                                title="think.er HUB Livingstone Location Map"
                                src="https://maps.google.com/maps?q=10A%20Off%20Natwange%20Street%2C%20Livingstone%2C%20Zambia&t=&z=16&ie=UTF8&iwloc=&output=embed"
                                width="100%"
                                height="220"
                                style="border:0;"
                                allowfullscreen=""
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                class="w-full block"
                            ></iframe>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between text-xs text-slate-500">
                            <span class="inline-flex items-center gap-1.5 text-slate-600">
                                <i class="fa-solid fa-location-dot text-xs" style="color: #7c3aed;"></i>
                                Livingstone, Zambia
                            </span>
                            <a
                                href="https://maps.app.goo.gl/vRW7DM6UbtwSXHkd7?g_st=aw"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 font-bold transition underline-offset-2 hover:underline"
                                style="color: #7c3aed;"
                            >
                                <span>Open in Google Maps</span>
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
            <div class="rounded-[2rem] border-2 p-8 lg:p-12 text-center lg:text-left relative overflow-hidden" style="border-color: #ddd6fe; background-color: #f9f8fe;">
                <div class="relative z-10 flex flex-col lg:flex-row items-center justify-between gap-6">
                    <div class="max-w-xl">
                        <h2 class="et-serif text-2xl lg:text-3xl font-extrabold leading-tight text-slate-900">
                            Upskill with curated courses or <span style="color: #7c3aed;">teach your expertise.</span>
                        </h2>
                        <p class="mt-2.5 text-xs sm:text-sm text-slate-500">Enroll in a course that fits your goals, or join as an instructor and manage your learners.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3.5 w-full lg:w-auto shrink-0">
                        <a href="{{ route('landing.instructors.apply') }}" class="et-btn-orange px-7 py-3.5 text-xs sm:text-sm font-bold text-center">Join as Instructor</a>
                        <a href="{{ route('register') }}" class="et-btn-purple px-7 py-3.5 text-xs sm:text-sm font-bold text-center">Join as Student</a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('partials.public-footer')

    @include('partials.legal-modals')
</body>
</html>
