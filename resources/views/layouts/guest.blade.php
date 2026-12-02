<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="color-scheme" content="light">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @include('partials.seo-meta', [
            'title' => 'Account Access | think.er HUB',
            'description' => 'Sign in or create your account to access think.er HUB management panels and course workflows.',
            'type' => 'website',
            'indexable' => false,
        ])

        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @include('partials.pwa-register')
    </head>
    <body class="public-layout hub-public font-sans antialiased text-slate-900 min-h-dvh" style="background-color: #f9f8fe;">
        @include('partials.app-preloader')

        <div class="relative min-h-dvh overflow-x-clip flex flex-col items-center justify-center py-10 px-4 sm:px-6 lg:px-8">
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -top-24 left-1/2 h-72 w-72 -translate-x-1/2 rounded-full blur-3xl" style="background: rgba(139, 92, 246, 0.12);"></div>
                <div class="absolute bottom-0 right-10 h-60 w-60 rounded-full blur-3xl" style="background: rgba(249, 115, 22, 0.08);"></div>
            </div>

            <div class="relative flex w-full max-w-2xl flex-col items-center">
                <a href="{{ route('home') }}" class="mb-6 inline-flex items-center gap-2.5 transition hover:opacity-90" aria-label="think.er HUB home">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-full text-white shadow-sm" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);">
                        <i class="fa-solid fa-book-open-reader text-sm"></i>
                    </span>
                    <span class="text-xl font-extrabold tracking-tight text-slate-900">
                        think.er <span style="color: #7c3aed;">HUB.</span>
                    </span>
                </a>

                <main class="w-full flex flex-col items-center">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
