<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Fariz DS theme bootstrap (mirrors fariz.dev index.html). Dark is the default;
             light = <html data-theme="light">; 'system' follows the OS. Runs before paint. --}}
        <meta name="theme-color" content="#09070f">
        <style>
            html { background-color: #09070f; }
            html[data-theme="light"] { background-color: #f0edf7; }
        </style>
        <script>
            try {
                var t = localStorage.getItem('theme') || 'dark';
                if (t === 'light' || (t === 'system' && matchMedia('(prefers-color-scheme: light)').matches)) {
                    document.documentElement.dataset.theme = 'light';
                    document.querySelector('meta[name="theme-color"]').setAttribute('content', '#f0edf7');
                }
                // .dark mirrors the theme for third-party code that sniffs it (Excalidraw, legacy dark: utilities)
                else document.documentElement.classList.add('dark');
            } catch (e) {}
        </script>

        <title data-inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
