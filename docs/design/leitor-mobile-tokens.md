# Leitor móvel — tokens visuais

> Derivado do design system «Haute Editorial Reader» do projeto Stitch «Mobile Ebook Reader Design».
> Consumir na implementação do leitor (#29). Valores em CSS.

## Cor

### Superfícies (marfim)

| Token | Valor | Uso |
|---|---|---|
| `surface` | `#fdf9ed` | Fundo principal do leitor |
| `background` | `#fdf9ed` | Fundo geral |
| `surface-container-lowest` | `#ffffff` | Cartões sobre superfície |
| `surface-container-low` | `#f7f3e7` | Superfícies secundárias |
| `surface-container` | `#f2eee2` | Gavetas, painéis |
| `surface-container-high` | `#ece8dc` | Hover/selecção subtil |
| `surface-container-highest` | `#e6e2d7` | Divisores fortes |
| `surface-dim` | `#dddace` | Fundo atenuado |

### Conteúdo

| Token | Valor | Uso |
|---|---|---|
| `on-surface` | `#1c1c15` | Texto principal |
| `on-surface-variant` | `#4f453f` | Texto secundário |
| `outline` | `#81756e` | Contornos |
| `outline-variant` | `#d3c4bc` | Divisores finos |

### Marca e acção

| Token | Valor | Uso |
|---|---|---|
| `primary` | `#392519` | Texto de marca, ícones |
| `primary-container` | `#513b2d` | Botões primários, progresso |
| `on-primary` | `#ffffff` | Texto sobre primário |
| `secondary` | `#6e5a4f` | Elementos secundários |
| `secondary-container` | `#f5dbcc` | Chips, destaques suaves |
| `tertiary` | `#312818` | Detalhes editoriais |
| `tertiary-container` | `#483e2c` | Superfícies escuras pontuais |

### Estado

| Token | Valor | Uso |
|---|---|---|
| `error` | `#ba1a1a` | Erros |
| `error-container` | `#ffdad6` | Fundo de erro |
| `on-error-container` | `#93000a` | Texto de erro |

### Translucidez do HUD

```css
--hud-bg: rgba(249, 245, 233, 0.88);
--hud-border: rgba(239, 223, 198, 0.6);
--hud-blur: blur(16px);
--hud-divider: rgba(81, 59, 45, 0.08);
```

## Tipografia

| Token | Família | Tamanho | Peso | Linha | Espaçamento |
|---|---|---|---|---|---|
| `display-lg` | Playfair Display | 38px | 600 | 46px | -0.02em |
| `display-lg-mobile` | Playfair Display | 30px | 600 | 38px | -0.01em |
| `headline-md` | Playfair Display | 26px | 500 | 34px | -0.01em |
| `headline-sm` | Playfair Display | 20px | 600 | 28px | — |
| `body-reading-lg` | EB Garamond | 20px | 400 | 32px | 0.01em |
| `body-reading-md` | EB Garamond | 17px | 400 | 28px | 0.01em |
| `body-ui` | Plus Jakarta Sans | 14px | 400 | 20px | — |
| `label-ui-md` | Plus Jakarta Sans | 12px | 600 | 16px | 0.04em |
| `label-ui-sm` | Plus Jakarta Sans | 10px | 700 | 14px | 0.08em |
| `numeral-editorial` | Playfair Display | 16px | 400 | 20px | 0.05em |

Famílias de recurso: `"Playfair Display", serif` · `"EB Garamond", serif` · `"Plus Jakarta Sans", system-ui, sans-serif`.

## Espaçamento

| Token | Valor |
|---|---|
| `space-xs` | 0.25rem (4px) |
| `space-sm` | 0.5rem (8px) |
| `space-md` | 1rem (16px) |
| `space-lg` | 1.5rem (24px) |
| `space-xl` | 2.25rem (36px) |
| `gutter` | 1rem (16px) |
| `gutter-tablet` | 1.5rem (24px) |
| `margin` | 1.25rem (20px) |
| `margin-tablet` | 2.5rem (40px) |

Zonas seguras: preenchimento superior mínimo de `2.75rem` (entalhe/notch); barra de progresso inferior a `1.5rem` acima da barra do sistema.

## Forma

| Token | Valor |
|---|---|
| `radius-sm` | 0.125rem (2px) |
| `radius` | 0.25rem (4px) |
| `radius-md` | 0.375rem (6px) |
| `radius-lg` | 0.5rem (8px) |
| `radius-xl` | 0.75rem (12px) |
| `radius-full` | 9999px (pílulas) |

Botões de acção e chips usam `radius-full`; cartões e molduras usam `radius-lg`.

## Elevação

- **Nível 0 — leitura:** plano, sem sombra.
- **Nível 1 — gavetas/menus:** superfície `surface-container`, divisor superior `1px solid var(--hud-divider)`; sombra difusa `0 8px 30px rgba(42, 28, 19, 0.04)` só se necessário.
- **Nível 2 — HUD:** fundo translúcido com `backdrop-filter: var(--hud-blur)` e contorno `1px solid var(--hud-border)`.

## Componentes-chave

- **Botão primário:** `primary-container` de fundo, `on-primary` de texto, altura 44px, `radius-full`.
- **Botão fantasma:** transparente, contorno `outline-variant`, texto `on-surface`.
- **Régua de progresso:** trilho `#efdfc6`, preenchimento `primary-container`; numeral `numeral-editorial` + percentagem `label-ui-md`.
- **Marcador de página:** fita minimalista `primary-container` no canto superior direito.
- **Gaveta de tipografia:** sliders com trilho `#efdfc6` e puxador `primary-container`.

## Largura de leitura

- Telemóvel: margem lateral `margin` (20px), 60–70 caracteres por linha no tamanho médio.
- Acima de 600px: conteúdo centrado com largura máxima de 680px; laterais preenchidas com `surface-dim`.
