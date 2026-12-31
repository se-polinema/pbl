<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Theme and text size: applied before paint to prevent a flash -->
        <script nonce="{{ $cspNonce }}">
            (function () {
                const stored = localStorage.getItem('theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (stored === 'dark' || (!stored && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
                const textSize = localStorage.getItem('textSize');
                if (textSize) {
                    document.documentElement.dataset.textSize = textSize;
                }
            })();
        </script>

        <!-- Scripts -->
        @routes(\App\Support\Access\ZiggyGroups::for(auth()->user()), nonce: $cspNonce)
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="h-full bg-canvas font-sans text-text antialiased">
        @inertia
    </body>
</html>
