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

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link
            rel="preload"
            as="style"
            href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap"
        />
        <link
            rel="stylesheet"
            href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap"
            media="print"
            onload="this.media='all'"
        />
        <noscript>
            <link
                rel="stylesheet"
                href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap"
            />
        </noscript>
        @if (in_array($page['component'] ?? null, ['Welcome', 'Catalog/Index', 'Catalog/Show', 'Legal/Show'], true))
            {{-- Fontes editoriais da landing sem bloquear o primeiro render. --}}
            <link
                rel="preload"
                as="font"
                type="font/woff2"
                crossorigin="anonymous"
                href="https://fonts.bunny.net/playfair-display/files/playfair-display-latin-600-normal.woff2"
            />
            <link
                rel="preload"
                as="style"
                href="https://fonts.bunny.net/css?family=eb-garamond:400,500|playfair-display:500,600|plus-jakarta-sans:400,500,600,700&display=swap"
            />
            <link
                rel="stylesheet"
                href="https://fonts.bunny.net/css?family=eb-garamond:400,500|playfair-display:500,600|plus-jakarta-sans:400,500,600,700&display=swap"
                media="print"
                onload="this.media='all'"
            />
            <noscript>
                <link
                    rel="stylesheet"
                    href="https://fonts.bunny.net/css?family=eb-garamond:400,500|playfair-display:500,600|plus-jakarta-sans:400,500,600,700&display=swap"
                />
            </noscript>
        @endif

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
