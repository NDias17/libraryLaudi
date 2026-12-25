# Laudi Maison — Sistema visual (redesign, ronda 1)

> Implementação da entrega do designer (#188) / issue #189.
> Este documento é a fonte de verdade para tokens, componentes, movimento e
> acessibilidade. O contrato de produto e de permissões continua em
> [`docs/product/ui-ux-map.md`](../product/ui-ux-map.md).
> Handoff: [`redesign-ronda-1-handoff.md`](redesign-ronda-1-handoff.md).
> Artefactos finais do designer (ronda 1, corrigidos): [`redesign-ronda-1/`](redesign-ronda-1/)
> — artboards HTML, `canvas.json` e README; é material de pré-visualização e não
> deve ser copiado para produção. O runtime de pré-visualização não é versionado
> (licença/proveniência por esclarecer; ver README do arquivo).

## Paleta

| Token Tailwind | CSS custom property | Valor | Uso |
| --- | --- | --- | --- |
| `framboesa` | `--color-framboesa` | `#C2185B` | Acção principal; texto branco (5,9:1) |
| `ameixa` | `--color-ameixa` | `#2E0F33` | Texto, barras flutuantes, foco |
| `pessego` | `--color-pessego` | `#FF9A62` | Destaque; **só com texto ameixa**, nunca branco |
| `rubor` | `--color-rubor` | `#FFE4EC` | Fundos suaves, selecção, estados vazios |
| `rosa` | `--color-rosa` | `#FFC2D4` | Acento suave / notas (cor "Rosa" na #192) |
| `secundario` | `--color-secundario` | `#6B4A6E` | Legendas e ajudas (7,4:1 sobre branco) |
| `linha` | `--color-linha` | `#E7E0E6` | Separadores e contornos |
| `suave` | `--color-suave` | `#F6F2F5` | Fundo de ecrãs (ex.: leitor) |
| `branco` | `--color-branco` | `#FFFFFF` | Superfícies |
| `sucesso` / `sucesso-suave` | `--color-sucesso` / `--color-sucesso-suave` | `#14532D` / `#DDF3E4` | Estados positivos (ex.: compras aprovadas) |

Exemplos: `bg-framboesa`, `text-ameixa`, `border-linha`, `bg-rubor`.

**Contraste:** framboesa com branco = 5,9:1; secundário com branco = 7,4:1;
ameixa com pêssego/rubor = AA. Não usar branco sobre pêssego.

## Tipografia

- **Títulos / display:** `Bricolage Grotesque` (600, 700) → `font-display`.
- **Interface / corpo:** `Instrument Sans` (400, 500, 600, 700) → `font-sans`
  (predefinido no `body`).
- Carregadas de `fonts.bunny.net` em `resources/views/app.blade.php` (com
  preload da Instrument Sans 400) e `font-display: swap`. No painel Filament:
  `->font('Instrument Sans')`.

Tamanhos mais usados: 12, 14, 16, 17 e 24 px. Títulos de página usam
`.lm-title-page` (`clamp(30px, 5vw, 40px)`), títulos de secção
`.lm-title-section` (24 px).

## Forma e medidas

- Botões com **48 px** de altura mínima; alvos de toque **≥ 44 px**
  (`.lm-btn-sm` e `.lm-icon-btn` = 44 px).
- Botões, chips e etiquetas em pílula (`--radius-pill: 999px`).
- Inputs/controlos: `--radius-control: 14px`; cartões: `--radius-card: 20px`
  e `--radius-card-lg: 28px`.
- Capas: raio `4px 12px 12px 4px` (lombada de 4 px, `.lm-cover`).
- Progresso de leitura em riscas (`.lm-progress`), como o corte das páginas.
- Grelha de espaçamento base: 4/8/12/16/20/24/28/32/40/48/64 px; padding de
  página mobile 20 px, desktop 40–64 px.
- Foco visível: contorno `3px` ameixa com `outline-offset: 2px`.

## Movimento e acessibilidade

Tokens CSS em `resources/css/design-system.css`:

| Token | Valor |
| --- | --- |
| `--lm-ease` | `cubic-bezier(0.2, 0.8, 0.2, 1)` |
| `--lm-duration-press` | `120ms` |
| `--lm-duration-dialog` | `260ms` |
| `--lm-duration-toast` | `300ms` |
| `--lm-duration-content` | `320ms` |
| `--lm-duration-progress` | `700ms` |
| `--lm-stagger` | `50ms` |

Classes base: `.lm-enter`, `.lm-enter-stagger`, `.lm-dialog-enter`,
`.lm-side-enter`, `.lm-toast` e animação `.lm-progress > span`.

Regras do designer: conteúdo surge e sobe 12 px (320 ms, atraso 50 ms);
diálogos sobem/crescem 260 ms; menu lateral entra pela esquerda 260 ms;
avisos entram pela direita 300 ms; progresso enche 700 ms; botões/ligações
encolhem 120 ms ao tocar. Na landing, animações específicas (paleta, estante,
fita, talão) serão implementadas na #190.

**`prefers-reduced-motion: reduce`:** todas as animações e transições são
desligadas globalmente em `design-system.css`, incluindo as definidas em
`landing.css`, `reader.css` e `streak.css`.

## Componentes base

Classes em `resources/css/design-system.css`:

- **Botões:** `.lm-btn` + `.lm-btn-primary`, `.lm-btn-secondary`,
  `.lm-btn-soft`, `.lm-btn-ghost`, `.lm-btn-danger`; `.lm-btn-sm`,
  `.lm-icon-btn`, `.lm-icon-btn-outline`.
- **Formulários:** `.lm-input`, `.lm-select`, `.lm-textarea`, `.lm-label`,
  `.lm-help`, `.lm-error`, `.lm-checkbox`.
- **Superfícies:** `.lm-card`, `.lm-card-lg`, `.lm-card-flat`;
  `.lm-empty-state`; `.lm-skeleton`; `.lm-toast`; `.lm-breadcrumb`.
- **Etiquetas:** `.lm-badge` + `.lm-badge-primary|soft|accent|outline|success`.
- **Tabs:** `.lm-tabs` + `.lm-tab` (estado activo via `aria-selected` ou
  `aria-pressed`).
- **Progresso:** `.lm-progress > span`, `.lm-progress-on-dark`.
- **Capas:** `.lm-cover` + `.lm-cover-accent|soft|dark`.

Componentes React reutilizáveis em `resources/js/Components/ui/`:

- `BrandMark` — símbolo e wordmark (variante `compact` e `tone` claro/escuro).
- `Badge`, `Card`, `EmptyState`, `Skeleton`, `Toast`.

Componentes Breeze existentes foram alinhados com o sistema:
`PrimaryButton`, `SecondaryButton`, `DangerButton`, `TextInput`,
`InputLabel`, `InputError`, `Checkbox`, `Modal`, `Dropdown`, `NavLink`,
`ResponsiveNavLink` e `FavoriteButton`.

## Marca e ícones

- Símbolo/wordmark: SVG da página com canto dobrado e monograma `LM`
  (`BrandMark` e `public/favicon.svg`, que usa o `icon.svg` do lote de ícones do
  designer).
- Favicon/app icons finais (`laudi-maison-icones.zip`): `public/favicon.ico`
  (16/32/48 px), `public/favicon-16.png`, `public/favicon-32x32.png`,
  `public/apple-touch-icon.png` (180 px), `public/icon-192.png`,
  `public/icon-512.png`, `public/icon-maskable-512.png` (fundo framboesa,
  margem segura), `public/icon-maskable.svg` e `public/site.webmanifest`. O
  `icon-maskable.svg` é o master vetorial do ícone maskable; o manifest usa o
  PNG maskable por compatibilidade.
- Linkados em `resources/views/app.blade.php` e `public/site.webmanifest`;
  cobertos por `tests/Feature/BrandAssetsTest.php`.

## Painel Filament

- Mantém-se em `/painel`, com admin/developer a partilhar acesso.
- Primária alterada para **Framboesa** em
  `app/Providers/Filament/AdminPanelProvider.php`; fonte `Instrument Sans`.
- Tokens Filament em `resources/css/filament/admin/theme.css`:
  `laudi-framboesa`, `laudi-ameixa`, `laudi-pessego`, `laudi-rubor`,
  `laudi-secundario`, `laudi-linha`; os nomes antigos
  (`laudi-ivory`, `laudi-sand`, `laudi-cocoa`, `laudi-dark`) mantêm-se como
  aliases para os widgets existentes.
- A reestruturação visual do painel foi feita na **#193** e segue os artboards
  da ronda 1: `resources/css/filament/admin/theme.css` define os tokens
  claro/escuro, login split-screen (hero ameixa + formulário branco), sidebar
  branca de 240 px com item activo em rubor e conta/«Terminar sessão» no fundo,
  topbar com pesquisa de 240 px e sino em círculo rubor, KPIs arredondados no
  dashboard, abas de estado nas listas, linhas compactas, acções circulares de
  44 px em rubor na lista de Ebooks, botões rubor nas Avaliações, formulário
  editorial de Ebooks em duas colunas, configurações em abas/cartões de 760 px
  com aviso ameixa de só leitura para developer, tabelas em cartões no
  telemóvel, uploads com área tracejada/ícone, modais de 488 px sem fechar e
  toasts/estados vazios. Acções principais usam framboesa com texto branco;
  despublicar e rejeitar usam ameixa com texto branco; cancelar usa rubor com
  texto ameixa. Os ecrãs principais usam secções/cartões (Ebooks/Compras) e
  mantêm os breadcrumbs só em páginas aninhadas. O PDF original carregado fica
  disponível por rota autenticada do painel. O rodapé da sidebar liga ao perfil
  Filament (`/painel/profile`) e o grupo Administração expõe Utilizadores apenas
  ao admin, com cartões, abas e acções circulares no mesmo tema. Evidência visual
  mobile/tablet/desktop: [`docs/qa/painel-redesign/`](../qa/painel-redesign/README.md).

## CSS alinhados

- `resources/css/app.css`: tokens `@theme` (cores, fontes, raios, sombras) e
  importação do sistema.
- `resources/css/design-system.css`: base, movimento e componentes.
- `resources/css/landing.css`: fontes Bricolage/Instrument, sombras e padrão
  do hero na paleta nova; reveal a 12 px.
- `resources/css/reader.css`: variáveis do leitor apontam para a paleta nova
  (alias antigos preservados até #191/#192).
- `resources/css/streak.css`: animações usam os tokens de movimento.
- `resources/css/filament/admin/theme.css`: tokens e aliases do painel.

## Páginas públicas (#190)

- Landing, catálogo, detalhe do Ebook, termos/privacidade e erros 403/404
  usam os tokens, botões, capas, progresso e movimento da ronda 1.
- A landing segue os ecrãs da ronda 1 (paleta de funcionalidades, estante,
  fita contínua, talão, FAQ e concierge) e mantém, por agora, as secções
  existentes de avaliações e CTA final e a imagem do hero configurável. A
  proposta final do designer (#188/#213) para retirar essas secções e imagem
  continua por validar em produto; não foram criadas chaves novas de
  `SiteContent`.
- Preços, WhatsApp, FAQ, imagens e estados provisórios continuam a depender
  do conteúdo configurado; sem imagem, a landing usa a capa ou o placeholder
  da paleta. Os erros 403/404 são Blade autónomos e contextuais (neutro,
  livro sem acesso e página não encontrada).
- Evidência visual e de acessibilidade em
  [`docs/qa/public-pages/`](../qa/public-pages/README.md).

## Estado das pendências de produto (do handoff)

Resolvido na #192: cores e nomes das notas apresentados na interface são Rosa,
Pêssego, Framboesa e Ameixa; os valores persistidos mantêm-se inalterados.
O título do Ebook também ocupa o centro do HUD do leitor. O cancelamento usa o
alertdialog desenhado na issue: mantém os textos exactos do aviso e esclarece
que um cupão libertado não se aplica à nova compra.

Entregue na #188 (correcções finais do designer): sete ecrãs de email
(incluindo «Compra criada» e «Comprovativo para revisão»), estados vazios da
estante da landing, ícones/favicon finais, proposta de conteúdo editável da
landing e especificação do painel actualizada em [`painel.md`](painel.md).

Continuam por validar antes de implementar:

- Textos auxiliares de recuperar/verificar email, textos de erros e outros
  diálogos/emails, e textos legais/FAQ da Laura.
- Nova secção «Os meus livros» na biblioteca e cancelamento de compra antes
  da aprovação (alterações de servidor/produto; ver handoff, issues 1 e 2).
- Aprovação da proposta de conteúdo editável e estrutura da nova página
  inicial (proposta final #188/#213): a #190 mantém avaliações, CTA final e
  imagem do hero configurável até decisão de produto; a proposta final retira
  essas secções e imagem.
- A frase sobre cupões para quem conquista medalhas face às regras reais.

## Checklist de QA visual

- [ ] Contraste AA em texto, botões, badges e estados de erro.
- [ ] Alvos de toque ≥ 44 px; botões principais com 48 px.
- [ ] Foco visível com teclado em todos os controlos.
- [ ] `prefers-reduced-motion` desliga todas as animações/transições.
- [ ] Layout mobile-first; sem overflow em 320/390 px.
- [ ] Tema Filament legível em claro e escuro.
- [ ] Nenhum placeholder de conteúdo inventado; preços/contactos/legal
      continuam com os estados provisórios definidos no mapa de produto.
