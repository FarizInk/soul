<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Set theme class + canvas bg before CSS loads to avoid a flash --}}
        {{-- Pre-paint canvas bg must match --background in app.css (fog / dusk-fog).
             Avoids a flash of the wrong canvas before the CSS + tokens load. --}}
        <style>
            html { background-color: #e9eae8; }
            html.dark { background-color: #16181a; }
        </style>
        <script>
            (function () {
                try {
                    var t = localStorage.getItem('theme');
                    var dark = t === 'dark' ||
                        (!t && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    if (dark) document.documentElement.classList.add('dark');
                } catch (e) {}
            })();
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
