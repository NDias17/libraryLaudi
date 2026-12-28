@php
    $locale = str_replace('_', '-', app()->getLocale());
    $actionIcon = static function (string $icon, int $size = 18): string {
        return match ($icon) {
            'book' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true" style="flex:none"><path d="M12 6c-3-2-6-2-9-1v13c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1zM12 6v13"/></svg>',
            'home' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true" style="flex:none"><path d="M4 11l8-7 8 7v9H4z"/></svg>',
            'bag' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true" style="flex:none"><path d="M5 8h14l-1 12H6zM9 8a3 3 0 016 0"/></svg>',
            'eye' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true" style="flex:none"><path d="M3 12s3-6 9-6 9 6 9 6-3 6-9 6-9-6-9-6zM12 10a2 2 0 100 4 2 2 0 000-4z"/></svg>',
            'search' => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true" style="flex:none"><path d="M11 4a7 7 0 100 14 7 7 0 000-14zM16 16l4 4"/></svg>',
            default => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true" style="flex:none"><path d="M6 11h12v9H6zM9 11V8a3 3 0 016 0v3"/></svg>',
        };
    };
@endphp
<!doctype html>
<html lang="{{ $locale }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ $title }} — Laudi Maison</title>
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link
            rel="stylesheet"
            href="https://fonts.bunny.net/css?family=bricolage-grotesque:600,700|instrument-sans:400,500,600,700&display=swap"
        >
        <style>
            :root {
                color-scheme: light;
                --framboesa: #c2185b;
                --ameixa: #2e0f33;
                --pessego: #ff9a62;
                --rubor: #ffe4ec;
                --secundario: #6b4a6e;
                --branco: #ffffff;
                --display: 'Bricolage Grotesque', 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
                --sans: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            }

            * { box-sizing: border-box; }

            body {
                margin: 0;
                min-height: 100vh;
                background: var(--branco);
                color: var(--ameixa);
                font-family: var(--sans);
                font-size: 16px;
                line-height: 1.5;
                -webkit-font-smoothing: antialiased;
            }

            a { color: var(--framboesa); }

            :focus-visible {
                outline: 3px solid var(--ameixa);
                outline-offset: 2px;
            }

            .page {
                min-height: 100vh;
                display: flex;
                flex-direction: column;
            }

            .site-header {
                padding: 16px 20px;
            }

            .brand {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                min-height: 44px;
                color: var(--ameixa);
                font-family: var(--display);
                font-weight: 700;
                letter-spacing: -0.01em;
                font-size: 19px;
                text-decoration: none;
            }

            .brand:hover { color: var(--ameixa); }

            main {
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
            }

            @keyframes lm-in {
                from {
                    opacity: 0;
                    transform: translateY(12px);
                }
            }

            .state {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 16px;
                max-width: 460px;
                text-align: center;
            }

            .state > * {
                animation: lm-in 320ms cubic-bezier(0.2, 0.8, 0.2, 1) backwards;
            }

            .state > :nth-child(2) { animation-delay: 50ms; }
            .state > :nth-child(3) { animation-delay: 100ms; }
            .state > :nth-child(4) { animation-delay: 150ms; }

            .state-icon {
                width: 88px;
                height: 88px;
                border-radius: 32px 32px 32px 8px;
                background: var(--pessego);
                color: var(--ameixa);
                display: flex;
                align-items: center;
                justify-content: center;
            }

            h1 {
                margin: 0;
                font-family: var(--display);
                font-weight: 700;
                letter-spacing: -0.01em;
                font-size: 30px;
                line-height: 1.1;
            }

            p {
                margin: 0;
                font-size: 16px;
                line-height: 1.5;
            }

            .actions {
                display: flex;
                flex-wrap: wrap;
                gap: 12px;
                justify-content: center;
            }

            .action {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                min-height: 48px;
                padding: 0 20px;
                border: 2px solid var(--ameixa);
                border-radius: 999px;
                font-family: var(--sans);
                font-size: 15px;
                font-weight: 700;
                line-height: 1.2;
                text-decoration: none;
                transition: transform 120ms ease-out, filter 120ms ease-out;
            }

            .action:active { transform: scale(0.97); }

            .action-primary {
                background: var(--framboesa);
                border-color: var(--framboesa);
                color: var(--branco);
            }

            .action-secondary {
                background: var(--branco);
                color: var(--ameixa);
            }

            .action-primary:hover,
            .action-secondary:hover {
                color: inherit;
                filter: brightness(0.95);
            }

            .action-primary:hover { color: var(--branco); }

            @media (hover: hover) {
                .action:hover { filter: brightness(0.95); }
            }

            @media (min-width: 640px) {
                .site-header { padding: 16px 40px; }
                h1 { font-size: 40px; }
            }

            @media (prefers-reduced-motion: reduce) {
                *, *::before, *::after {
                    animation: none !important;
                    transition: none !important;
                }
            }
        </style>
    </head>
    <body>
        <div class="page">
            <header class="site-header">
                <a class="brand" href="{{ route('home') }}" aria-label="Laudi Maison — início">
                    <svg width="32" height="32" viewBox="0 0 40 40" aria-hidden="true">
                        <path d="M8 0h20l12 12v20a8 8 0 01-8 8H8a8 8 0 01-8-8V8a8 8 0 018-8z" fill="#C2185B"/>
                        <path d="M28 0l12 12H32a4 4 0 01-4-4z" fill="#FF9A62"/>
                        <path d="M9 12v17h8M20 29V14l5.5 8 5.5-8v15" fill="none" stroke="#FFFFFF" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Laudi Maison
                </a>
            </header>

            <main>
                <div class="state">
                    <span class="state-icon" aria-hidden="true">
                        {!! $actionIcon($icon, 40) !!}
                    </span>
                    <h1>{{ $title }}</h1>
                    <p>{{ $message }}</p>
                    <div class="actions">
                        @foreach ($actions as $action)
                            <a
                                class="action action-{{ $action['variant'] ?? 'primary' }}"
                                href="{{ $action['url'] }}"
                            >
                                {!! $actionIcon($action['icon'] ?? 'home') !!}
                                {{ $action['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
