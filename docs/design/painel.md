# Painel de administração — especificação de design

> Issue original: [#120](https://github.com/NDias17/libraryLaudi/issues/120) · Redesign visual: [#193](https://github.com/NDias17/libraryLaudi/issues/193)
> Especificação visual: [`design-system.md`](design-system.md)
> Evidência visual: [`docs/qa/painel-redesign/`](../qa/painel-redesign/README.md)
> Regras de produto: [`PLANO.md`](../../PLANO.md)

## 1. Objetivo

Transformar a página inicial do painel Filament (`/painel`) num ponto de partida
por papel, com a mesma linguagem visual dos artboards da ronda 1
(`Adm_*.dc.html`/`Admin.dc.html`). A administração vê o que precisa de decisão
editorial; o developer vê o estado técnico. Quem chega ao painel não deve ter
de procurar a tarefa do dia no menu.

O login de `admin`/`developer` (frontend `/login` ou `/painel/login`) entra directamente em `/painel`; `/dashboard` e os cartões pessoais ficam reservados à leitora. O link de conta do site para staff aponta para `/painel`.

A implementação vive em `app/Filament/Pages/Dashboard.php`, nos widgets de
`app/Filament/Widgets/` e no tema
`resources/css/filament/admin/theme.css`. A visibilidade é decidida por
`canView()` em cada widget, não por condicionais na view.

## 2. Papéis

| Papel | O que vê no painel | O que não vê |
| --- | --- | --- |
| Administração | Quatro KPIs (`AdminOverview`), Compras por validar, Ebooks a processar ou com falha, notificações recentes, atalhos editoriais e Utilizadores | Estado técnico (fila, armazenamento, versões) |
| Developer | Estado do sistema em quatro KPIs, Ebooks a processar ou com falha, atalhos técnicos | Compras por validar e notificações da conta de administração |
| Leitora | Nada — o painel exige um papel com acesso | — |

O developer continua com acesso ao recurso de Compras definido nas issues
anteriores; o dashboard não expõe dados de leitoras nem duplica essa lista.

## 3. Widgets

| Widget | Papel | Conteúdo | Vazio |
| --- | --- | --- | --- |
| `AdminOverview` | admin | Quatro KPIs: Compras por validar (pêssego), Ebooks publicados (rubor), Com falha (rosa), Avaliações (branco) | Valores a zero |
| `PendingPurchases` | admin | Código (em link), Ebook, enviada há quanto; ligação «Ver todas» | «Sem compras por validar» |
| `EbooksNeedingAttention` | admin, developer | Ebooks em processamento ou com falha, estado e última actualização; ligação «Ver Ebooks»; título em texto simples | «Nada à espera» |
| `RecentNotifications` | admin | Últimas cinco notificações da própria conta, em lista com ícone de sino | «Ainda sem notificações» |
| `AdminShortcuts` | admin | Atalhos em cartões rubor: Ebooks, Compras, Conteúdo do site, Regras de leitura | — |
| `SystemStatus` | developer | Quatro KPIs técnicos: Fila, Falhas na fila, Armazenamento, Versões | Valores a zero ou «Indisponível» |
| `DeveloperShortcuts` | developer | Atalhos em cartões rubor: Ebooks e PDFs, Conteúdo do site, Regras de leitura | — |

O bloco `StaffOnboarding` mantém-se como widget autónomo (e coberto por
testes), mas não é renderizado no dashboard — os artboards não têm bloco de
primeiros passos. Os atalhos do dashboard apontam apenas para páginas
editoriais/técnicas; a gestão de contas vive no grupo **Administração →
Utilizadores**, visível apenas para `admin`.

## 4. Privacidade

- O widget de notificações consulta só a conta autenticada.
- O estado técnico conta linhas de `jobs` e `failed_jobs` e lê o disco; não toca
  em tabelas de leitoras.
- Os widgets de compras e Ebooks mostram apenas o código de referência e o
  título, sem nome, email ou telefone. Esses dados ficam na página da compra,
  com o acesso já definido no recurso.
- A lista de Utilizadores mostra nome, email e papel apenas à administração; o
  developer não tem acesso ao recurso.

## 5. Cores e tema

O redesign da #193 aplica a paleta da ronda 1: a cor primária é **Framboesa**
(`#C2185B`), com texto branco. O item activo da navegação usa fundo **Rubor**
(`#FFE4EC`) e o texto principal é **Ameixa** (`#2E0F33`). Superfícies brancas,
texto secundário `#6B4A6E`, linhas `#E7E0E6` e avisos em **Pêssego** (`#FF9A62`)
com texto ameixa. O modo escuro usa tokens próprios com contraste equivalente.

O tema próprio (`resources/css/filament/admin/theme.css`) importa o tema do
Filament e declara os tokens `laudi-*`, incluindo `--laudi-action-*` para as
acções; os nomes antigos (`laudi-ivory`, `laudi-sand`, `laudi-cocoa`,
`laudi-dark`) mantêm-se como aliases para os widgets existentes.

Aplicação directa dos artboards:

- **Login:** composição split-screen — painel esquerdo ameixa com a marca, a
  frase «Beleza que se lê, página a página.» e o padrão riscado pêssego; à
  direita, formulário branco com ícone pêssego, título «Entrar no painel»,
  campos Email/Palavra-passe, «Lembrar-me» e CTA «Entrar» em framboesa. Em
  mobile o hero desaparece e a marca passa para o topo.
- **Chrome:** sidebar branca de 240 px, grupos sem chevrons, item activo em
  rubor; rodapé com nome, papel e botão «Terminar sessão» rubor com contorno
  framboesa. Topbar com pesquisa global de 240 px e sino de notificações em
  círculo rubor; marca visível no topo em mobile.
- **Dashboard:** KPIs arredondados a 20 px com ícone, número e etiqueta; cartões
  brancos de widgets com ligações sublinhadas em framboesa; atalhos em grelha
  de duas colunas com fundo rubor.
- **Tabelas:** abas de estado em pílula no cabeçalho da tabela, pesquisa e
  «Filtros» no mesmo cartão, linhas compactas, capa 34×48 na lista de Ebooks,
  acções circulares de 44 px em rubor e paginação «A mostrar N resultados» / «10
  por página». Só os links de coluna (ex.: código da compra) usam framboesa e
  sublinhado.
- **Acções e modais:** acções principais em framboesa, despublicação e rejeição
  em ameixa, cancelar em rubor com texto ameixa; modais de 488 px (440 px de
  conteúdo + 24 px de padding), título 22 px, descrição 16 px, sem ícone nem
  botão de fechar, rodapé alinhado à direita com Cancelar antes do CTA e ícone
  no CTA.
- **Configurações:** abas em cartão branco em pílula (largura intrínseca quando
  há poucas abas, 760 px em Conteúdo do site), cartões brancos com campos,
  grelha de cupões de três colunas com barra pêssego e botão Guardar com ícone.
  Para developer, aviso ameixa de 14 px de raio a largura total: «Só leitura. A
  conta de developer não altera estas definições.»
- **Formulários:** Ebooks em duas colunas — Informação à esquerda; Ficheiros e
  Publicação à direita, com badge de estado e datas em `dd/mm/aaaa hh:mm`.
  Uploads com área tracejada rubor, ícone de upload e texto «Arrasta um
  ficheiro ou selecciona».

## 6. Estados e layout

- Estados vazios com uma frase que explica o que vai aparecer ali, sem tom de
  culpa.
- Uma coluna até `xl` e duas colunas a partir daí: em tablet a largura da barra
  lateral deixa as tabelas demasiado estreitas para duas colunas.
- Tabelas empilhadas em mobile (`stackedOnMobile`): cada linha vira etiqueta e
  valor dentro do cartão, com etiquetas a 14 px, sem colunas fora do ecrã nem
  scroll horizontal.
- Listas de Ebooks/Compras/Avaliações usam abas de estado: Ebooks começa em
  «Todos», Compras em «Em validação» (como o artboard) e Avaliações em «Todas».
- Acções de linha em botão circular de ícone (44 px) na lista de Ebooks;
  Compras não tem acções de linha (a revisão vive no detalhe); Avaliações usa
  botões rubor «Ocultar»/«Restaurar».
- Detalhe de Compra em duas colunas: Compra + Percurso à esquerda e Comprovativo
  à direita, com breadcrumb `Compras › código` e acções Aprovar/Rejeitar no topo.
- No formulário de Ebook, a capa mostra a imagem actual, o PDF original
  carregado abre pela rota autenticada do painel sem expor o caminho privado, e
  o estado de processamento (barra/erro) aparece no cartão Publicação.
- Sem scroll horizontal em 390, 1024 e 1440 px; alvos de toque ≥ 44 px e foco
  visível em todos os controlos.

## 7. Perfil e gestão de utilizadores

- **Perfil (`/painel/profile`):** página Filament no layout do painel com três
  cartões — «Dados da conta» (Nome, Email, Papel em leitura), «Alterar
  palavra-passe» (actual + nova + confirmação) e «Eliminar conta» (confirmação
  com a palavra-passe actual; a última conta de administração não pode ser
  eliminada). Alterar email ou palavra-passe exige a palavra-passe actual; email
  alterado volta a ficar por confirmar. O rodapé da sidebar inclui a ligação
  «Perfil».
- **Utilizadores (`/painel/users`):** recurso exclusivo de `admin` (o developer
  recebe 403 e não vê o atalho). Lista com abas por papel (Todos, Administração,
  Developer, Leitoras), pesquisa, filtro por papel e edição. Criar conta define
  nome, email, papel e palavra-passe inicial (email marcado como confirmado);
  editar permite mudar nome/email/papel e repor palavra-passe sem alterar a
  existente quando o campo fica vazio. O admin não altera o próprio papel nem a
  própria palavra-passe por aqui (usa o Perfil); não há eliminação de contas para
  evitar cascatas destrutivas. O modelo `User` e o enum `UserRole` já cobriam
  `leitor`/`admin`/`developer`; este ecrã acrescenta a gestão.

## 8. Fora do âmbito

- Novos recursos de painel além de Perfil e Utilizadores.
- Métricas de leitura agregadas ou listagens de leitoras fora de Utilizadores.
- Alterações ao fluxo de validação de compras, que continua no recurso próprio.
- A chave `site.catalog_meta_description` mantém-se no `SiteContentSchema` para
  SEO, mas não é apresentada no editor de Conteúdo do site (não existe no
  artboard).
