# Redesign do painel Filament — QA da #193

> Issue: [#193](https://github.com/NDias17/libraryLaudi/issues/193) · Dependência: #189
> Aplicação real com build de produção, SQLite dedicado de QA e Chromium headless.

Evidência do painel Filament em `/painel`, alinhado com os artboards da ronda 1
(`Adm_*`/`Admin.dc.html`): login split-screen, chrome da sidebar/topbar, KPIs do
dashboard, abas de estado nas listas, acções circulares, formulário editorial de
Ebooks em duas colunas, detalhe de Compra com Percurso/Comprovativo,
configurações em abas/cartões, modais e estados de leitura. O acesso
admin/developer e as restrições existentes mantêm-se: o developer é somente
leitura nas configurações, não vê avaliações ocultas nem acções de moderação, e
o seu dashboard é técnico.

## Capturas

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-login-desktop.png` | Login split-screen: painel ameixa com a frase da marca e formulário branco à direita |
| `02-login-dark.png` | Login em modo escuro com a mesma composição |
| `03-login-mobile.png` | Login a 390 px: marca no topo, sem hero nem scroll horizontal |
| `04-dashboard-admin-desktop.png` | Dashboard admin com 4 KPIs, Compras por validar, Ebooks, Notificações e Atalhos; conta no rodapé da sidebar |
| `05-dashboard-admin-dark.png` | Dashboard admin em modo escuro |
| `06-dashboard-admin-tablet.png` | Dashboard admin a 1024 px, sem scroll horizontal |
| `07-ebooks-list-desktop.png` | Lista de Ebooks com abas de estado, capa, acções circulares e paginação do artboard |
| `08-ebooks-list-tablet.png` | Lista de Ebooks a 1024 px, sem scroll horizontal |
| `09-ebook-edit-desktop.png` | Editar Ebook em duas colunas (Informação / Ficheiros + Publicação), uploads e PDF original |
| `09b-ebook-edit-error-desktop.png` | Editar Ebook em falha: estado Falhou, erro de processamento e Reprocessar |
| `09c-ebook-edit-processing-desktop.png` | Editar Ebook em processamento: barra e mensagem «A processar o PDF.», sem acções de topo |
| `09d-ebook-create-desktop.png` | Criar Ebook em duas colunas, dropzones com ícone, «Criar e criar novo» e Cancelar |
| `10-ebook-view-desktop.png` | Ver Ebook com cartões Capa e Dados, breadcrumb Ebooks › título e Editar/Despublicar |
| `11-ebook-publish-modal.png` | Modal de publicação (488 px): copy, ícone, framboesa e rubor |
| `11b-ebook-unpublish-modal.png` | Modal de despublicação: copy, ícone, ameixa e rubor |
| `12-purchases-list-desktop.png` | Lista de Compras com aba inicial «Em validação», código em link e sem acções de linha |
| `13-purchase-detail-desktop.png` | Detalhe de compra com breadcrumb Compras › código, Compra/Percurso/Comprovativo e acções do artboard |
| `13b-purchase-approve-modal.png` | Modal de aprovação em framboesa e rubor |
| `13c-purchase-reject-modal.png` | Modal de rejeição com motivo, ícone e botões ameixa/rubor |
| `14-reviews-admin-desktop.png` | Avaliações no admin: abas, estrelas, estados e botões rubor Ocultar/Restaurar |
| `14b-review-hide-modal.png` | Modal de ocultar avaliação com motivo e botões ameixa/rubor |
| `15-reading-rules-admin-desktop.png` | Regras de leitura: abas em pílula, cartão de 760 px, toggles e Guardar regras |
| `16-toast-regras.png` | Toast de sucesso ao guardar regras |
| `17-coupon-rules-admin-desktop.png` | Regras de cupões: aviso pêssego e seis cartões em grelha de 3 colunas |
| `18-site-content-admin-desktop.png` | Conteúdo do site admin em abas/cartão de 760 px |
| `18b-site-content-developer-desktop.png` | Conteúdo do site developer: aviso «Só leitura» a largura total e campos bloqueados |
| `19-purchase-detail-mobile.png` | Detalhe de compra a 390 px |
| `19b-purchases-list-mobile.png` | Lista de compras em cartões a 390 px |
| `20-dashboard-admin-mobile.png` | Dashboard admin a 390 px: KPIs em 2 colunas e widgets empilhados |
| `21-dashboard-admin-mobile-menu.png` | Menu lateral mobile aberto com conta e terminar sessão no fundo |
| `22-ebooks-list-mobile.png` | Tabela de Ebooks transformada em cartões no telemóvel |
| `23-dashboard-developer-desktop.png` | Dashboard developer com 4 KPIs técnicos e Atalhos, sem compras |
| `24-reviews-developer-desktop.png` | Avaliações no developer: só visíveis, sem acções |
| `25-reading-rules-developer-desktop.png` | Regras de leitura em modo de leitura com aviso do artboard |
| `26-coupon-rules-developer-desktop.png` | Regras de cupões em modo de leitura com aviso do artboard |
| `27-site-content-mobile.png` | Conteúdo do site a 390 px, sem scroll horizontal |
| `28-ebook-edit-mobile.png` | Editar Ebook a 390 px com secções empilhadas |
| `29-reviews-mobile.png` | Avaliações em cartões a 390 px |
| `30-reading-rules-mobile.png` | Regras de leitura a 390 px, abas a ocupar o cartão |
| `31-profile-desktop.png` | Perfil no painel: dados da conta, papel, alteração de palavra-passe e eliminação da conta |
| `31b-profile-mobile.png` | Perfil no painel a 390 px |
| `32-users-admin-desktop.png` | Gestão de Utilizadores (admin): abas por papel, filtros e edição |
| `33-users-create-desktop.png` | Criar Utilizador: dados da conta e palavra-passe inicial |
| `34-users-mobile.png` | Gestão de Utilizadores a 390 px, em cartões |

## Verificações no browser

| Cenário | Resultado |
| --- | --- |
| Login split-screen desktop/mobile, modo escuro e sem scroll | PASS — hero ameixa, formulário 400 px, CTA framboesa 48 px |
| Login do site de staff → `/painel`, link «Painel» nativo | PASS — navegação completa, sem iframe Inertia |
| Dashboard admin: KPIs, sidebar, topbar, rodapé e modo escuro | PASS — 4 KPIs, sidebar 240 px, rodapé com conta, sem scroll em 1024/1440 |
| Dashboard developer: KPIs técnicos e Atalhos | PASS — Fila/Falhas/Armazenamento/Versões sem dados de leitoras |
| Ebooks: abas, capa, acções circulares, paginação e filtragem | PASS — linha 76 px, capa 34×48, acções 44 px em rubor |
| Editar/criar/ver Ebook: 2 colunas, estados, uploads e PDF original | PASS — uploads carregados, PDF 200 `application/pdf`, datas formatadas |
| Modais de publicar/despublicar | PASS — 488 px, título 22 px, sem fechar, ícone no CTA e copy do artboard |
| Compras: lista, detalhe, modais de aprovar/rejeitar | PASS — aba inicial Em validação, só o código em link, motivo e cores do artboard |
| Avaliações: admin vs developer, estrelas e modal de ocultar | PASS — botões rubor, modal ameixa/rubor, developer sem acções |
| Regras de leitura, cupões e conteúdo do site (admin) | PASS — abas/cartões de 760 px, aviso pêssego, grelha 3×2 e toast |
| Configurações em modo developer | PASS — aviso ameixa de só leitura, campos bloqueados e sem guardar |
| Mobile 390 px e tablet 1024 px em todos os ecrãs principais | PASS — sem scroll horizontal nem tabela cortada |
| Lista de Avaliações com breadcrumb `Ebooks › Avaliações`; listas sem breadcrumbs | PASS |
| Perfil dentro do `/painel` (dados da conta e palavra-passe) | PASS — formulário 760 px, link «Perfil» no rodapé da sidebar |
| Gestão de Utilizadores (admin) e bloqueio ao developer | PASS — 4 contas, abas por papel, criar/editar; developer recebe 403 e não vê o atalho |

Resultado completo: **40/40 PASS** — [`resultados-browser.json`](resultados-browser.json).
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
  capturas focam os ecrãs principais, erros de processamento e estados
  vazios/toast.
- A revisão de contraste automatizada (axe/Lighthouse) fica para a issue de QA
  #196; aqui verificou-se visualmente e por estilos computados os tokens dos
  dois modos.
