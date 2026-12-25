# Redesign do painel Filament — QA da #193

> Issue: [#193](https://github.com/NDias17/libraryLaudi/issues/193) · Dependência: #189
> Aplicação real com build de produção, SQLite dedicado de QA e Chromium headless.

Evidência do tema claro/escuro, login, sidebar, topbar, notificações, breadcrumbs,
tabelas/filtros/badges/acções, formulários, modais, toasts e estados vazios do
painel Filament em `/painel`. O acesso admin/developer e as restrições de
permissão existentes mantêm-se: developer é somente leitura nas configurações,
não vê avaliações ocultas nem acções de moderação, e o seu dashboard é técnico.

## Capturas

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-login-desktop.png` | Login do painel com marca, cartão de 28 px e ação principal em framboesa |
| `02-login-dark.png` | Login em modo escuro com a mesma hierarquia visual |
| `03-login-mobile.png` | Login a 390 px, sem scroll horizontal |
| `04-dashboard-admin-desktop.png` | Dashboard admin com onboarding, compras por validar, ebooks com falha, notificações e atalhos |
| `05-dashboard-admin-dark.png` | Dashboard admin em modo escuro |
| `06-dashboard-admin-tablet.png` | Dashboard admin a 1024 px, uma coluna de widgets |
| `07-ebooks-list-desktop.png` | Lista de Ebooks com ações em ícone, badges e colunas essenciais |
| `08-ebooks-list-tablet.png` | Lista de Ebooks em tablet, sem scroll horizontal da página |
| `09-ebook-edit-desktop.png` | Editar Ebook em secções: identidade, ficheiros/processamento (capa actual e PDF original) e publicação/preço |
| `10-ebook-view-desktop.png` | Ver Ebook com infolist em secções e acções editoriais |
| `11-ebook-publish-modal.png` | Modal de publicação em framboesa e rubor, com a copy do artboard |
| `11b-ebook-unpublish-modal.png` | Modal de despublicação em ameixa e rubor, com a copy do artboard |
| `12-purchases-list-desktop.png` | Lista de compras com estados, filtros e acções de revisão em ícone |
| `13-purchase-detail-desktop.png` | Detalhe de compra com breadcrumbs, secções e comprovativo privado |
| `13b-purchase-approve-modal.png` | Modal de aprovação em framboesa e rubor, com a copy do artboard |
| `13c-purchase-reject-modal.png` | Modal de rejeição com motivo da rejeição, botões em ameixa e rubor |
| `14-reviews-admin-desktop.png` | Avaliações no admin: vê ocultas, estados e acções de ocultar/repor; lista sem breadcrumbs |
| `14b-review-hide-modal.png` | Modal de ocultar avaliação com motivo, botões em ameixa e rubor |
| `15-reading-rules-admin-desktop.png` | Regras de leitura com abas e acção Guardar (admin) |
| `16-toast-regras.png` | Toast de sucesso ao guardar regras |
| `17-coupon-rules-admin-desktop.png` | Regras de cupões com aviso, estado vazio e secções por medalha |
| `18-site-content-admin-desktop.png` | Conteúdo do site com abas e campos do editor |
| `19-purchase-detail-mobile.png` | Detalhe de compra a 390 px |
| `20-dashboard-admin-mobile.png` | Dashboard admin a 390 px, widgets empilhados |
| `21-dashboard-admin-mobile-menu.png` | Menu lateral mobile aberto com nome no fundo |
| `22-ebooks-list-mobile.png` | Tabela de Ebooks transformada em cartões no telemóvel |
| `23-dashboard-developer-desktop.png` | Dashboard developer com estado do sistema, sem compras por validar |
| `24-reviews-developer-desktop.png` | Avaliações no developer: só visíveis, nome abreviado, sem acções |
| `25-reading-rules-developer-desktop.png` | Regras de leitura em modo de leitura (campos desactivados, sem Guardar) |
| `26-coupon-rules-developer-desktop.png` | Regras de cupões em modo de leitura |

## Verificações no browser

| Cenário | Resultado |
| --- | --- |
| Login com marca e cartão arredondado (28 px) | PASS |
| Login em modo escuro | PASS — `html.dark` ativo |
| Login mobile sem scroll horizontal (390 px) | PASS |
| Sidebar com item ativo em rubor (`rgb(255, 228, 236)`) e nome no fundo | PASS |
| Dashboard admin claro/escuro, desktop/tablet/mobile | PASS — sem scroll horizontal |
| Lista de Ebooks em desktop/tablet/mobile | PASS — tabela cabe no ecrã em desktop; cartões em tablet e mobile |
| Editar/ver Ebook com estado do processamento e próximo passo | PASS — uploads carregados, capa actual visível e PDF original disponível (200, `application/pdf`) |
| Modal de publicação | PASS — fundo framboesa/branco e cancelar rubor/ameixa, copy do artboard |
| Modal de despublicação | PASS — fundo ameixa/branco e cancelar rubor/ameixa, copy do artboard |
| Lista e detalhe de compra desktop/mobile | PASS |
| Modais de aprovação e rejeição de compra | PASS — cores do artboard, motivo da rejeição e copy exacta |
| Avaliações: admin vs developer (visíveis/ocultas e acções) | PASS |
| Modal de ocultar avaliação | PASS — motivo, copy do artboard e botões em ameixa/rubor |
| Regras de leitura e cupões: admin guarda, developer só lê | PASS |
| Toast de sucesso ao guardar regras | PASS |
| Lista de Avaliações sem breadcrumbs; páginas aninhadas com trilho completo | PASS |
| Ebooks: acções em botão de ícone com tooltip | PASS |
| Páginas de configuração mantêm permissões existentes | PASS |

Resultado completo: **31/31 PASS** — [`resultados-browser.json`](resultados-browser.json).
Os dados fictícios e as contas de QA estão em [`cenario.json`](cenario.json).

## Como foi gerado

Pré-requisitos: build de produção concluído (`npm run build`) e Playwright com
Chromium disponível. O seed é fail-closed e só escreve em SQLite de QA
(`database/qa*.sqlite`, ambiente `local`/`testing`).

```bash
touch database/qa-painel.sqlite
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
  php artisan migrate:fresh --force
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
  php artisan db:seed --class=MedalSeeder --force
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
  php scripts/qa/painel-redesign-seed.php

APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
  APP_URL=http://127.0.0.1:8155 SESSION_DRIVER=file CACHE_STORE=file \
  php -S 127.0.0.1:8155 -t public scripts/evidence-router.php

QA_BASE_URL=http://127.0.0.1:8155 node scripts/qa/painel-redesign-browser.cjs
```

`CACHE_STORE=file` é necessário para o mailbox de notificações do Filament
sobreviver entre pedidos Livewire no servidor de QA; com `array`, os toasts não
são entregues.

## Limitações

- Capturas em Chromium headless a 390, 1024 e 1440 px, não em dispositivos
  físicos.
- O ecrã de erro/loading global do Filament e os estados de indisponibilidade
  do developer continuam cobertos pelos testes de feature existentes; as
  capturas focam os ecrãs principais e os estados vazios/toast.
- A revisão de contraste automatizada (axe/Lighthouse) fica para a issue de QA
  #196; aqui verificou-se visualmente e por estilos computados os tokens dos
  dois modos.
