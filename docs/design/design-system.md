# Laudi Maison — Sistema visual (redesign, ronda 1)

> Implementação da entrega do designer (#188) / issue #189.
> Este documento é a fonte de verdade para tokens, componentes, movimento e
> acessibilidade. O contrato de produto e de permissões continua em
> [`docs/product/ui-ux-map.md`](../product/ui-ux-map.md).
> Handoff original: [`redesign-ronda-1-handoff.md`](redesign-ronda-1-handoff.md).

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
  (`BrandMark` e `public/favicon.svg`).
- Favicon/app icons: `public/favicon.svg`, `public/favicon.ico`,
  `public/favicon-32x32.png`, `public/apple-touch-icon.png`,
  `public/icon-192.png`, `public/icon-512.png`,
  `public/icon-maskable-512.png` (fundo framboesa, margem segura) e
  `public/site.webmanifest`.
- Linkados em `resources/views/app.blade.php`.

## Painel Filament

- Mantém-se em `/painel`, com admin/developer a partilhar acesso.
- Primária alterada para **Framboesa** em
  `app/Providers/Filament/AdminPanelProvider.php`; fonte `Instrument Sans`.
- Tokens Filament em `resources/css/filament/admin/theme.css`:
  `laudi-framboesa`, `laudi-ameixa`, `laudi-pessego`, `laudi-rubor`,
  `laudi-secundario`, `laudi-linha`; os nomes antigos
  (`laudi-ivory`, `laudi-sand`, `laudi-cocoa`, `laudi-dark`) ficam como
  aliases para os widgets existentes até à #193.
- A reestruturação visual do painel (sidebar branca, item activo em rubor,
  tabelas em cartões no telemóvel, breadcrumbs, login, formulários) é feita
  na **#193**; o tema suporta claro/escuro nativo do Filament.

## CSS alinhados

- `resources/css/app.css`: tokens `@theme` (cores, fontes, raios, sombras) e
  importação do sistema.
- `resources/css/design-system.css`: base, movimento e componentes.
- `resources/css/landing.css`: animações da paleta, estante, fita, talão,
  FAQ, barra de degustação e `scroll-margin` das âncoras públicas.
- `resources/css/reader.css`: variáveis do leitor apontam para a paleta nova
  (alias antigos preservados até #191/#192).
- `resources/css/streak.css`: animações usam os tokens de movimento.
- `resources/css/filament/admin/theme.css`: tokens e aliases do painel.

## Páginas públicas (#190)

- Landing, catálogo, detalhe do Ebook, termos/privacidade e erros 403/404
  usam os tokens, botões, capas, progresso e movimento da ronda 1.
- A landing preserva o conteúdo existente de `SiteContent` (hero, passos,
  livros, amostra, FAQ, concierge, CTA final e footer) e mapeia-o para os
  novos blocos: paleta de funcionalidades, estante, fita contínua, talão,
  avaliações, FAQ, concierge e CTA final. Não foram criadas chaves novas.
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

Continuam por validar antes de implementar:

- Textos auxiliares de recuperar/verificar email, restantes textos de erros,
  diálogos e emails, e textos legais/FAQ da Laura.
- Nova secção «Os meus livros» na biblioteca e cancelamento de compra antes
  da aprovação (alterações de servidor/produto; ver handoff, issues 1 e 2).
- Quais os campos do módulo de conteúdo que passam a ser editáveis para os
  novos blocos da landing (#193); a #190 mantém as chaves existentes.
- A frase sobre cupões para quem conquista medalhas: a landing usa copy
  alinhada com a regra real de medalhas de sequência, a confirmar antes de
  publicar.

## Checklist de QA visual

- [ ] Contraste AA em texto, botões, badges e estados de erro.
- [ ] Alvos de toque ≥ 44 px; botões principais com 48 px.
- [ ] Foco visível com teclado em todos os controlos.
- [ ] `prefers-reduced-motion` desliga todas as animações/transições.
- [ ] Layout mobile-first; sem overflow em 320/390 px.
- [ ] Tema Filament legível em claro e escuro.
- [ ] Nenhum placeholder de conteúdo inventado; preços/contactos/legal
      continuam com os estados provisórios definidos no mapa de produto.
