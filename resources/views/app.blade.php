<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="{{ data_get($page, 'props.seo.robots', 'noindex, nofollow') }}">

        {{-- O título é gerido pelo Inertia (`Head`/`Seo`). Nas páginas com SSR
             o título vem no `@inertiaHead`; nas páginas só de cliente fica um
             fallback que o Inertia substitui depois de hidratar. --}}
        @unless (in_array($page['component'] ?? null, ['Welcome', 'Catalog/Index', 'Catalog/Show', 'Legal/Show'], true))
            <title inertia>{{ config('app.name', 'Laravel') }}</title>
        @endunless

        {{-- Identidade da ronda 1 do redesign: Bricolage Grotesque (títulos) e
             Instrument Sans (interface). --}}
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link
            rel="preload"
            as="font"
            type="font/woff2"
            crossorigin="anonymous"
            href="https://fonts.bunny.net/instrument-sans/files/instrument-sans-latin-400-normal.woff2"
        />
        <link
            rel="preload"
            as="style"
            href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600,700&display=swap"
        />
        <link
            rel="stylesheet"
            href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600,700&display=swap"
            media="print"
            onload="this.media='all'"
        />
        <noscript>
            <link
                rel="stylesheet"
                href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600,700&display=swap"
            />
        </noscript>

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/Pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
