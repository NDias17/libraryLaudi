@php
    $locale = str_replace('_', '-', app()->getLocale());
@endphp
<!doctype html>
<html lang="{{ $locale }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} — Laudi Maison</title>
        <style>
            :root {
                color-scheme: light;
                --ivory: #f9f5e9;
                --sand: #efdfc6;
                --cocoa: #513b2d;
                --ink: #2a1c13;
            }

            * { box-sizing: border-box; }

            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                padding: 1.5rem;
                background: var(--ivory);
                color: var(--ink);
                font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            }

            main {
                width: 100%;
                max-width: 28rem;
                padding: clamp(1.75rem, 5vw, 2.75rem);
                border: 1px solid var(--sand);
                border-radius: 1.25rem;
                background: #fffdf7;
                box-shadow: 0 18px 48px rgba(42, 28, 19, 0.08);
                text-align: center;
            }

            .brand {
                margin: 0 0 1.75rem;
                font-family: Georgia, 'Times New Roman', serif;
                font-size: 0.9rem;
                font-weight: 600;
                letter-spacing: 0.18em;
                text-transform: uppercase;
                color: var(--cocoa);
            }

            .code {
                margin: 0;
                font-family: Georgia, 'Times New Roman', serif;
                font-size: clamp(3.5rem, 14vw, 5rem);
                line-height: 1;
                color: var(--cocoa);
            }

            h1 {
                margin: 1rem 0 0.75rem;
                font-family: Georgia, 'Times New Roman', serif;
                font-size: clamp(1.5rem, 6vw, 2rem);
                font-weight: 500;
                line-height: 1.2;
            }

            p.message {
                margin: 0;
                font-size: 0.9375rem;
                line-height: 1.65;
                color: rgba(42, 28, 19, 0.75);
            }

            a.action {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-height: 2.75rem;
                margin-top: 1.75rem;
                padding: 0 1.4rem;
                border-radius: 999px;
                background: var(--cocoa);
                color: var(--ivory);
                font-size: 0.875rem;
                font-weight: 600;
                text-decoration: none;
            }

            a.action:hover,
            a.action:focus-visible {
                background: var(--ink);
            }

            a.action:focus-visible {
                outline: 2px solid var(--cocoa);
                outline-offset: 3px;
            }
        </style>
    </head>
    <body>
        <main>
            <p class="brand">Laudi Maison</p>
            <p class="code" aria-hidden="true">{{ $code }}</p>
            <h1>{{ $title }}</h1>
            <p class="message">{{ $message }}</p>
            <a class="action" href="{{ $actionUrl }}">{{ $actionLabel }}</a>
        </main>
    </body>
</html>
