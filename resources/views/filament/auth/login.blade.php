<div class="laudi-login-page">
    <div class="laudi-login">
        <aside class="laudi-login-hero" aria-hidden="true">
            <div class="laudi-login-hero-brand">
                @include('filament.brand-logo')
            </div>

            <p class="laudi-login-hero-tagline">Beleza que se lê, página a página.</p>

            <div class="laudi-login-progress">
                <span></span>
            </div>
        </aside>

        <main class="laudi-login-main">
            <div class="laudi-login-mobile-brand">
                @include('filament.brand-logo')
            </div>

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
