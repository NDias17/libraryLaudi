# Afinação UX pós-produção — QA da #223

> Issue: [#223](https://github.com/NDias17/libraryLaudi/issues/223)
> Aplicação real com build de produção, SQLite dedicado de QA e Chromium headless (Playwright), com cliques e navegação reais.

Matriz de browser para os três blocos reportados após o deploy de produção:

1. **Navbar mobile** — overlay de viewport inteira, botão X, links grandes sublinhados, fade in/out suave, Escape, foco e scroll do body bloqueado.
2. **Hero e onboarding** — remoção do eyebrow e da trust line, paleta visível sem scroll em 390×844 e 375×812, stagger subtil no onboarding e movimento contínuo discreto nos índices.
3. **Painel** — tema claro por omissão mesmo com sistema em dark, toggle visível com persistência, notificações fecháveis (X, clique fora, Escape, voltar nativo) em desktop e mobile, back nativo sem sair de `/painel`, logout e marca a encaminhar para a landing.

## Capturas

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-landing-mobile-hero.png` | Landing a 390×844: hero sem eyebrow/trust line e paleta visível no primeiro ecrã |
| `02-menu-mobile-aberto.png` | Menu mobile em overlay fullscreen, X visível e links grandes sublinhados |
| `03-onboarding-leitora.png` | Onboarding da leitora no dashboard com stagger e índices com movimento discreto |
| `04-login-claro.png` | Login do painel em claro por omissão (contexto com sistema em dark) e marca ligada à landing |
| `05-painel-claro-com-toggle.png` | Dashboard admin em claro com toggle de tema e sino de notificações na topbar |
| `06-painel-escuro-toggle.png` | Dashboard admin depois de alternar para escuro |
| `07-notificacoes-desktop.png` | Slide-over de notificações no desktop com X, lista e cabeçalho sem sobreposição |
| `08-notificacoes-mobile.png` | Slide-over de notificações a 390 px com faixa clicável para fechar fora e X visível |
| `09-logout-landing.png` | Landing após logout, com sessão terminada |

## Verificações no browser

| Cenário | Resultado |
| --- | --- |
| Landing 390×844 e 375×812 | PASS — sem eyebrow/trust line, paleta termina em 775 px (abaixo do fold em ambos), sem scroll horizontal |
| Menu mobile | PASS — ocupa 390×844, X 44×44, links 33 px sublinhados, fade-out intermédio, Escape restaura foco, link Biblioteca navega |
| Onboarding leitora | PASS — cartão 0.44 s, passos com delays 0.11/0.17/0.23/0.29 s, índices `lm-breathe` 6 s, acções em fade |
| Painel: tema | PASS — login e painel em claro com `prefers-color-scheme: dark`; toggle 44 px alterna, persiste em localStorage e volta ao claro |
| Notificações desktop | PASS — X 44×44 "Fechar" sem sobreposição, clique fora, Escape, voltar nativo fecha e mantém `/painel`, X limpa histórico |
| Notificações mobile | PASS — drawer 350 px com faixa de 40 px clicável, X, Escape, voltar nativo fecha e mantém `/painel`, sem scroll horizontal |
| Logout e marca | PASS — logout → `/`; marca do topbar (mobile/desktop) e do login → `/` |
| Regressão do painel (#193) | PASS — matriz existente `painel-redesign-browser.cjs` mantém 40/40 PASS |

Resultado completo: **9/9 PASS** — [`resultados-browser.json`](resultados-browser.json).

## Como foi gerado

```bash
npm run build
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
  php scripts/qa/painel-redesign-seed.php
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
  APP_URL=http://127.0.0.1:8155 SESSION_DRIVER=file CACHE_STORE=file \
  php -S 127.0.0.1:8155 -t public scripts/evidence-router.php

QA_BASE_URL=http://127.0.0.1:8155 node scripts/qa/pos-producao-223-browser.cjs
```

O guião faz real login de UI para validar o tema por omissão e reutiliza a
sessão nos restantes ecrãs do painel, evitando o limite de tentativas de login
do Filament. As capturas são de Chromium headless, não de dispositivos físicos.
