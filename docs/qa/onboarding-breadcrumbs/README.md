# Onboarding, breadcrumbs, motion e estados globais — QA da #194

> Issue: [#194](https://github.com/NDias17/libraryLaudi/issues/194) · Dependência: #189
> Aplicação real com build de produção, SQLite dedicado de QA e Chromium headless.

Evidência do onboarding de leitora e de staff, dos breadcrumbs na conta e no painel,
das transições com `prefers-reduced-motion` e dos estados globais (skip link,
toasts de flash, teclado e cópia neutra de 403). Todos os dados são fictícios e
identificados como QA; não foram inventados preços, contactos ou copy editorial.

## Capturas

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-dashboard-onboarding-mobile.png` | Dashboard da leitora a 390 px com o onboarding de 4 passos e o botão «Fechar e não voltar a mostrar» |
| `03-conta-biblioteca-breadcrumbs.png` | Biblioteca com breadcrumb `A minha conta > A minha biblioteca` e `aria-current="page"` |
| `04-leitor-dica.png` | Leitor com a dica contextual «Dica do leitor», fechável e escondida na primeira interacção |
| `05-painel-onboarding-admin.png` | Painel de admin com o onboarding de staff em três passos: upload → publicar → validar compras |
| `06-painel-breadcrumbs-novo-ebook.png` | Página «Novo Ebook» com breadcrumb `Painel > Ebooks > Novo Ebook` |
| `07-painel-breadcrumbs-compra.png` | Detalhe de compra com breadcrumb `Painel > Compras > LM-QA194003` |
| `08-reduced-motion.png` | Dashboard com `prefers-reduced-motion: reduce`: animações e transições desligadas |
| `09-painel-onboarding-developer.png` | Painel de developer com passos de PDF/publicação, sem menção nem ligação a compras |

Nas listas de Ebooks e Compras do painel não há breadcrumb; nas páginas aninhadas
existe sempre o trilho completo até à página actual. As páginas da conta usam
`nav[aria-label="Navegação estrutural"]` e o mesmo padrão de item actual.

## Verificações no browser

| Cenário | Resultado |
| --- | --- |
| Onboarding de leitora visível no dashboard | PASS — 4 passos reais, botão acessível e ligação ao catálogo |
| Saltar para o conteúdo é o primeiro alvo de teclado | PASS — Tab foca «Saltar para o conteúdo» e Enter salta para `#conteudo` |
| Fechar onboarding de leitora persiste depois de recarregar | PASS — accionado com Enter; estado guardado no servidor |
| Breadcrumbs consistentes na área da conta | PASS — Biblioteca, notas, cupões e perfil com item actual e ligação à conta |
| Alvos de toque têm pelo menos 44 px | PASS — breadcrumb 95×44 px; fechar dica 44×44 px; fechar aviso 44×44 px |
| Dica contextual do leitor aparece e fecha-se ao interagir | PASS — setas do teclado viram a página e escondem a dica |
| Fecho explícito da dica do leitor persiste | PASS — fechada com botão e persistida no servidor |
| Movimento reduzido desliga animações e transições | PASS — `animation: none` e transições a `0s` |
| Onboarding de admin mostra upload → publicar → compras | PASS — três passos reais visíveis no painel |
| Onboarding de admin fecha e persiste | PASS — fechado com teclado e persistido no servidor |
| Breadcrumbs do painel nas páginas aninhadas e escondidos nas listas | PASS — criar/editar Ebook e detalhe de compra com trilho; listas limpas |
| Dica do leitor persiste para staff | PASS — admin fechou a dica e o estado persistiu no servidor |
| Onboarding do developer não menciona nem liga a compras | PASS — só passos de PDF/publicação |

Resultado completo: **13/13 PASS** — [`resultados-browser.json`](resultados-browser.json).
Os dados das contas e do cenário estão em [`cenario.json`](cenario.json).

## Resultados técnicos

| Verificação | Resultado |
| --- | --- |
| Matriz de browser (Playwright/Chromium) | **13/13 PASS** |
| Suite completa (`php artisan test`) | **555 testes: 540 passados, 15 skipped** (3351 asserções) |
| PHPStan (`./vendor/bin/phpstan analyse`) | 0 erros |
| Pint (`./vendor/bin/pint --test`) | Verde |
| TypeScript (`npm run typecheck`) | Verde |
| ESLint / Prettier / build (cliente + SSR) | Verdes |

Os testes cobrem ainda: persistência de dismissal por utilizador, chaves de
onboarding independentes, validação de chaves, fecho da dica do leitor por
staff (admin e developer), isolamento entre leitoras, onboarding de
admin/developer no widget Filament, breadcrumbs explícitos nas páginas do
painel e a copy neutra da página 403.

## Como foi gerado

Pré-requisitos: build de produção concluído (`npm run build`) e Playwright com
Chromium disponível. O seed é fail-closed e só escreve em SQLite de QA
(`database/qa*.sqlite`, ambiente `local`/`testing`).

```bash
touch database/qa-onboarding.sqlite
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
  php artisan migrate:fresh --force
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
  php scripts/qa/onboarding-breadcrumbs-seed.php

APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
  APP_URL=http://127.0.0.1:8144 SESSION_DRIVER=file CACHE_STORE=array \
  php -S 127.0.0.1:8144 -t public scripts/evidence-router.php

QA_BASE_URL=http://127.0.0.1:8144 node scripts/qa/onboarding-breadcrumbs-browser.cjs
```

O script volta a escrever `resultados-browser.json` e as capturas em
`docs/qa/onboarding-breadcrumbs/`. Para repetir a matriz a partir do estado
inicial, executar novamente o seed antes do browser (o fecho do onboarding e da
dica fica persistido no servidor).

## Limitações

- Capturas mobile em Chromium headless a 390 px e desktop a 1280 px, não em
  dispositivos físicos.
- O fecho do onboarding e da dica persiste no servidor para utilizadores
  autenticados; visitantes usam `localStorage` apenas para o fallback local.
- O onboarding de staff é um widget Filament no painel; não substitui os fluxos
  reais de upload, publicação ou validação de compras, apenas liga a eles.
- A Nielsen/Nielsen heurística não é automatizada; a revisão de teclado, foco,
  `aria-current`, skip link, `prefers-reduced-motion` e cópia neutra cobre os
  critérios verificáveis no browser.
