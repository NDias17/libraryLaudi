# QA pós-redesign — evidência da #196

Validação integrada de regressão funcional, permissões por papel, acessibilidade (WCAG 2.0/2.1 A/AA) e regressão visual mobile/desktop sobre `dev` (`b670a2c`), com build de produção, SSR activo, SQLite dedicado de QA e Chromium headless. Todos os dados utilizados (livros, contas, compras, notas, cupões e avaliações) são fictícios de QA.

> **Nota sobre o estado de `dev` nesta execução:** o PR #214 (#190 — páginas públicas) já está integrado em `dev`, bem como #191 (autenticação e área de conta), #192 (compra e leitor) e #194 (onboarding e breadcrumbs). O PR #215 (#193 — redesign visual do painel Filament) ainda estava aberto no momento desta execução; por isso, o painel `/painel` foi validado funcionalmente e em permissões no estado actual de `dev` e deverá receber uma verificação visual rápida após a entrada do #215.

## Resumo dos resultados

- **Suite automatizada local:** PHPUnit **587 testes** (584 passaram, 3 skipped, 3 684 asserções), PHPStan/Larastan sem erros, Pint conforme, ESLint, Prettier, TypeScript (`tsc --noEmit`) e `npm run build` (cliente + SSR) verdes.
- **Browser QA ([`resultados-browser.json`](resultados-browser.json)):** **72/72 verificações PASS**, **0 FAIL**, **18 páginas analisadas com axe-core (0 violações WCAG 2.0/2.1 A/AA)**, **0 overflows horizontais em 390 px** e **7 capturas curadas**.
- **Defeitos críticos encontrados:** nenhum defeito bloqueante funcional, de permissões ou de acessibilidade automática nesta execução.

## Checklist de regressão por papel (mapa #185)

| Papel | Fluxos e permissões verificados | Estado |
| --- | --- | --- |
| **Visitante** | Landing (`/`), catálogo (`/biblioteca`), detalhe (`/biblioteca/{slug}`), degustação permitida (página 1), bloqueio 403 fora da degustação (`/leitor/{slug}/paginas/5`), legais (`/termos`, `/privacidade`), 404, redireccionamento de rotas privadas (`/dashboard`, `/minha-biblioteca`, `/notas`, `/cupoes`, `/painel`), erro de credenciais em `/login`, ocultação de rascunhos | PASS |
| **Leitor** | Login real -> `/dashboard`, `/minha-biblioteca`, `/biblioteca/medalhas`, `/notas`, `/cupoes`, `/profile`, compra pendente (`/compras/{id}`), leitor completo além da degustação (`/leitor/{slug}/4`), bloqueio 403 em `/painel` | PASS |
| **Admin** | Login Filament em `/painel/login` -> `/painel`, `/painel/ebooks`, `/painel/purchases`, `/painel/reviews`, `/painel/site-content-settings` | PASS |
| **Developer** | Login Filament -> `/painel`, `/painel/ebooks`, `/painel/purchases`, `/painel/reading-rules-settings`, `/painel/coupon-rules-settings`, `/painel/site-content-settings` | PASS |
| **Acessibilidade & estados** | Teclado: apenas o skip link «Saltar para o conteúdo» no primeiro `Tab` da landing, mais o axe-core (não é uma travessia completa por teclado). `prefers-reduced-motion: reduce`: `matchMedia` activo e, via `getComputedStyle`, `animationDuration` e `transitionDuration` ≤ 0,01 s em todos os elementos da landing; sem a preferência, há elementos com duração superior. Alvos ≥ 44 px em mobile: links e botões visíveis de navegação e CTA (`header a/button`, `nav a/button`, `.lm-btn`, `.lm-icon-btn`, `main a[href="/biblioteca"]`), não todos os links de texto. 0 overflow em 390 px, ecrãs sem violações axe-core, estado vazio da landing e catálogo sem placeholders de teste | PASS |

## Capturas curadas (7)

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-landing-desktop.png` | Landing em desktop (1280x900) com livros publicados, avaliações e FAQ |
| `02-landing-mobile.png` | Landing em mobile (390x844) sem overflow horizontal |
| `03-livro-detalhe-mobile.png` | Detalhe do Ebook em mobile (390x844) com avaliações verificadas e CTAs |
| `04-conta-dashboard-mobile.png` | Área de conta / dashboard da leitora em viewport mobile (390x844, sem página inteira), com a barra inferior fixa ancorada em baixo |
| `05-leitor-mobile.png` | Leitor de Ebook na página 4/8 (compra aprovada) em mobile (390x844) |
| `06-painel-admin-desktop.png` | Painel Filament autenticado como admin em desktop (1280x900) |
| `07-estado-vazio-mobile.png` | Estado vazio da landing sem livros publicados em mobile (390x844) |

## Testes de usabilidade com utilizadores reais (pendente de sessões humanas)

A issue #196 prevê validação com **2–3 utilizadores reais** (leitora e staff). O `axe-core` e os scripts de browser não substituem sessões humanas nem testes com leitores de ecrã em dispositivos físicos. Fica abaixo o guião pronto para registar as sessões:

| Sessão | Perfil | Tarefas a observar | Resultado / fricções | Data |
| --- | --- | --- | --- | --- |
| U1 | Leitora | Encontrar um livro, ler degustação, iniciar compra e retomar leitura em `/dashboard` | _Pendente de sessão humana_ | — |
| U2 | Leitora | Criar/consultar nota no leitor, verificar medalhas e cupões em telemóvel real | _Pendente de sessão humana_ | — |
| U3 | Staff (Admin) | Aceder a `/painel`, rever compra pendente e consultar catálogo de Ebooks | _Pendente de sessão humana_ | — |

## Como repetir

Pré-requisito do seed: extensão PHP **GD** (`imagecreatetruecolor` / `imagepng`) para gerar as capas. O texto usa uma fonte TTF encontrada em caminhos comuns de Linux, macOS ou Windows; se não houver fonte TTF (ou suporte FreeType), o título é desenhado com `imagestring()`. Se o GD estiver inactivo, é escrito um PNG mínimo válido para o seed não falhar.

`playwright` e `axe-core` não são dependências do projecto; instala-os sem alterar o `package.json`:

```bash
npm run build
npm install --no-save playwright axe-core

touch database/qa-pos-redesign.sqlite
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/qa-pos-redesign.sqlite" \
  CACHE_STORE=file SESSION_DRIVER=file php artisan migrate:fresh --force

# Servidor SSR (terminal 1)
APP_ENV=local APP_URL=http://127.0.0.1:8196 \
  DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/qa-pos-redesign.sqlite" \
  CACHE_STORE=file SESSION_DRIVER=file node bootstrap/ssr/ssr.js

# Aplicação (terminal 2)
APP_ENV=local APP_URL=http://127.0.0.1:8196 \
  DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/qa-pos-redesign.sqlite" \
  CACHE_STORE=file SESSION_DRIVER=file \
  php -S 127.0.0.1:8196 -t public scripts/evidence-router.php

# Script de QA (terminal 3)
node scripts/qa/pos-redesign-browser.cjs
```
