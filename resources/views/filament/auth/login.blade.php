<div class="laudi-login-page">
    <div class="laudi-login">
        <aside class="laudi-login-hero">
            <a
                href="{{ url('/') }}"
                class="laudi-login-hero-brand laudi-brand-link"
                aria-label="Ir para a página inicial da Laudi Maison"
            >
                @include('filament.brand-logo')
            </a>

            <p class="laudi-login-hero-tagline">Beleza que se lê, página a página.</p>

            <div class="laudi-login-progress" aria-hidden="true">
                <span></span>
            </div>
        </aside>

        <main class="laudi-login-main">
            <a
                href="{{ url('/') }}"
                class="laudi-login-mobile-brand laudi-brand-link"
                aria-label="Ir para a página inicial da Laudi Maison"
            >
                @include('filament.brand-logo')
            </a>

            <div class="laudi-login-box">
                <span class="laudi-login-icon" aria-hidden="true">
                    <x-filament::icon icon="heroicon-m-arrow-right-on-rectangle" />
                </span>

                <h1 class="laudi-login-heading">Entrar no painel</h1>

                {{ $this->content }}
            </div>
        </main>
    </div>

    <x-filament-actions::modals />
</div>
