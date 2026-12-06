<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'SABAYRA Cambodia') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            background: radial-gradient(circle at 50% 0%, #1E293B 0%, #0F172A 50%, #020617 100%);
            min-height: 100vh;
        }
        .ambient-glow {
            position: absolute;
            top: -40px;
            left: 50%;
            transform: translateX(-50%);
            width: min(680px, 100vw);
            height: 360px;
            background: radial-gradient(circle, rgba(249,115,22,0.22) 0%, rgba(245,158,11,0.08) 45%, transparent 72%);
            filter: blur(72px);
            pointer-events: none;
            z-index: 0;
        }
    </style>
</head>
<body class="font-sans antialiased text-slate-100 flex flex-col justify-between min-h-dvh relative overflow-x-clip selection:bg-brand-500 selection:text-white {{ app()->getLocale() === 'km' ? 'font-khmer' : '' }}">

    <!-- Ambient background light -->
    <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="ambient-glow"></div>
    </div>

    <!-- Top Navigation Bar for Auth -->
    <header class="relative z-10 max-w-6xl w-full mx-auto px-4 sm:px-6 py-4 sm:py-6 flex items-center justify-between gap-2">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-300 hover:text-white transition px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 backdrop-blur-md">
            <x-icon name="arrow-left" size="sm" class="text-brand-400" />
            <span>Back to Home</span>
        </a>

        <!-- Language Switcher Pill -->
        <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
            <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-xs font-semibold text-slate-200 backdrop-blur-md transition">
                <span class="w-4 h-3 overflow-hidden rounded-xs inline-flex items-center shrink-0">
                    @if(app()->getLocale() === 'km')
                        <img src="{{ asset('images/flags/kh.svg') }}" alt="Khmer" class="w-full h-full object-cover">
                    @else
                        <img src="{{ asset('images/flags/us.svg') }}" alt="English" class="w-full h-full object-cover">
                    @endif
                </span>
                <span class="uppercase font-bold tracking-wider">{{ app()->getLocale() }}</span>
                <x-icon name="chevron-down" size="xs" class="text-slate-400" />
            </button>

            <div x-show="open" x-transition.opacity.scale.origin.top.right.duration.150ms @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-40 bg-slate-900 border border-slate-700/80 rounded-xl shadow-2xl py-1.5 text-xs z-50">
                <a href="{{ route('locale.switch', 'en') }}" class="flex items-center justify-between px-3.5 py-2 text-slate-300 hover:bg-slate-800 hover:text-white transition {{ app()->getLocale() === 'en' ? 'text-brand-400 font-semibold bg-slate-800/60' : '' }}">
                    <span class="flex items-center gap-2">
                        <img src="{{ asset('images/flags/us.svg') }}" alt="English" class="w-4 h-3 rounded-xs object-cover">
                        <span>English</span>
                    </span>
                    @if(app()->getLocale() === 'en')
                        <x-icon name="check" size="xs" class="text-brand-400" />
                    @endif
                </a>
                <a href="{{ route('locale.switch', 'km') }}" class="flex items-center justify-between px-3.5 py-2 text-slate-300 hover:bg-slate-800 hover:text-white transition {{ app()->getLocale() === 'km' ? 'text-brand-400 font-semibold bg-slate-800/60' : '' }}">
                    <span class="flex items-center gap-2">
                        <img src="{{ asset('images/flags/kh.svg') }}" alt="Khmer" class="w-4 h-3 rounded-xs object-cover">
                        <span class="font-khmer">ភាសាខ្មែរ</span>
                    </span>
                    @if(app()->getLocale() === 'km')
                        <x-icon name="check" size="xs" class="text-brand-400" />
                    @endif
                </a>
            </div>
        </div>
    </header>

    <!-- Centered Card Container -->
    <main class="relative z-10 flex-1 flex items-center justify-center px-4 py-8 sm:py-12">
        <div class="w-full max-w-[440px]">
            {{ $slot }}
        </div>
    </main>

    <!-- Auth Footer -->
    <footer class="relative z-10 py-6 text-center text-xs text-slate-400">
        <p>&copy; {{ date('Y') }} SABAYRA Cambodia &middot; Smarter Business, Simpler Every Day.</p>
    </footer>

    <x-toast-container />
</body>
</html>
