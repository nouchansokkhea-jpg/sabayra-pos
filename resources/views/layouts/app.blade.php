<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'SABAYRA Cambodia') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />

    <script>
        (function () {
            try {
                if (localStorage.getItem('sabayra_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
        window.sbToast = function (detail) {
            window.dispatchEvent(new CustomEvent('notify', { detail: detail }));
        };
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-900 dark:text-slate-100 overflow-x-clip {{ app()->getLocale() === 'km' ? 'font-khmer' : '' }}">
    <div class="min-h-screen flex flex-col">
        @include('layouts.navigation')

        @isset($header)
            <header class="bg-white dark:bg-slate-800/80 border-b border-slate-200/80 dark:border-slate-800 shadow-2xs">
                <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <main class="flex-1">
            {{ $slot }}
        </main>
    </div>

    <x-toast-container />
</body>
</html>
