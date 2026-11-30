# Leitor móvel — tokens visuais

> Paleta oficial da Laudi Maison, usada nas exportações de referência em [`leitor-mobile/`](leitor-mobile/) e a aplicar na implementação do leitor (#29). Valores em CSS.
>
> **Nota de estado — design system:** no Stitch, o asset «Leitor Mobile» (`assets/ebe96504dd0344489a6ce521acb15e73`, projeto `17285962212582240978`) tem as quatro cores oficiais com os valores exactos: marfim `#F9F5E9`, areia `#EFDFC6`, cacau `#513B2D` e escuro `#2A1C13`. O servidor gera automaticamente **47 tokens Material 3** adicionais a partir dessas cores, com valores fora da paleta — por exemplo `error` `#BA1A1A`, `tertiary` `#1A2D31`, `primary` `#392519` e `surface` `#FDF9ED`. A API MCP não expõe escrita para `namedColors` (`update_design_system` rejeita o campo) e não existe operação suportada para remover esses tokens; a correcção teria de ser feita manualmente na interface Theme do Stitch.
>
> O design system **não está aplicado** ao projeto (`designSystemRef` nulo): os ecrãs E1–E6 mantêm o HTML actual e não foram recoloriados. Os tokens oficiais abaixo são a fonte de verdade para as exportações e para a implementação (#29); os 47 tokens M3 gerados pelo servidor não fazem parte da identidade oficial.

## Cor

Todos os tokens semânticos derivam de quatro valores base. Não introduzir branco puro, cinzas, vermelhos, verdes ou rosas.

| Base | Valor | Papel |
|---|---|---|
| Marfim | `#F9F5E9` | Fundo, folha de leitura, texto sobre castanho |
| Areia | `#EFDFC6` | Superfícies, cartões, painéis, divisores |
| Cacau | `#513B2D` | Acção, botões, ícones activos, contornos |
| Escuro | `#2A1C13` | Texto principal, ícones em repouso |

### Superfícies

| Token | Valor | Uso |
|---|---|---|
| `surface` | `#F9F5E9` | Fundo principal do leitor |
| `surface-bright` | `#F9F5E9` | Realce de superfície |
| `surface-container-lowest` | `#F9F5E9` | Página/folha de leitura |
| `surface-container-low` | `#EFDFC6` | Cartões e painéis |
| `surface-container` | `#EFDFC6` | Gavetas e painéis |
| `surface-container-high` | `#EFDFC6` | Selecção subtil |
| `surface-container-highest` | `#EFDFC6` | Esqueletos de carregamento |
| `surface-variant` | `#EFDFC6` | Miniaturas e divisores |

### Conteúdo

| Token | Valor | Uso |
|---|---|---|
| `on-surface` | `#2A1C13` | Texto principal |
| `on-surface-variant` | `#2A1C13` | Texto secundário |
| `outline` | `#513B2D` | Contornos e separadores textuais |
| `outline-variant` | `#EFDFC6` | Divisores finos |

### Marca e acção

| Token | Valor | Uso |
|---|---|---|
| `primary` | `#513B2D` | Texto de marca, ícones activos |
| `primary-container` | `#513B2D` | Botões primários e acções fortes |
| `on-primary` | `#F9F5E9` | Texto sobre primário |
| `secondary` | `#513B2D` | Elementos secundários |
| `secondary-container` | `#EFDFC6` | Chips e destaques suaves |
| `on-secondary-container` | `#2A1C13` | Texto sobre chips |
| `primary-fixed` | `#EFDFC6` | Monograma e realces |
| `primary-fixed-dim` | `#EFDFC6` | Realces atenuados |
| `secondary-fixed` | `#EFDFC6` | Superfícies fixas |

### Estado

Não há cor de erro dedicada. Os estados de erro usam `primary`/`on-surface`; a mensagem e o ícone carregam o significado. Se for necessário um alias semântico na implementação, usar `error = #513B2D`, sem vermelho.

### Translucidez do HUD

```css
--hud-bg: rgba(249, 245, 233, 0.90);
--hud-border: rgba(239, 223, 198, 0.60);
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

Zonas seguras: preenchimento superior mínimo de `2.75rem` (entalhe/notch); barra de navegação inferior a `1.5rem` acima da barra do sistema.

## Forma

Valores alinhados com o `tailwind.config` real do projeto.

| Token | Valor |
|---|---|
| `radius` | 0.125rem (2px) |
| `radius-lg` | 0.25rem (4px) |
| `radius-xl` | 0.5rem (8px) |
| `radius-full` | 0.75rem (12px) |

Botões, chips, indicador de página e gaveta usam `radius-full` (12px); cartões e molduras usam `radius-lg` (4px) ou `radius-xl` (8px).

## Elevação

- **Nível 0 — leitura:** plano, sem sombra.
- **Nível 1 — gavetas/menus:** superfície `surface-container` (`#EFDFC6`), divisor superior `1px solid var(--hud-divider)`; sombra difusa `0 8px 30px rgba(42, 28, 19, 0.04)` só se necessário.
- **Nível 2 — HUD:** fundo translúcido com `backdrop-filter: var(--hud-blur)` e contorno `1px solid var(--hud-border)`.

## Componentes-chave

- **Botão primário:** `#513B2D` de fundo, `#F9F5E9` de texto, altura 44px, `radius-full`.
- **Botão fantasma:** transparente, contorno `#EFDFC6`, texto `#2A1C13`.
- **Indicador de página:** página actual em `#2A1C13` (ou `#513B2D` quando activa), total em `#513B2D`.
- **Painel de controlos:** superfície `#EFDFC6`, miniaturas em `#F9F5E9`, selecção com contorno `#513B2D`.
- **Esqueleto de carregamento:** `#EFDFC6`, com espaço reservado igual ao da página; usado no carregamento inicial, nova página e páginas individuais da vista contínua.
- **Cartão de erro:** superfície `#F9F5E9` sobre fundo `#EFDFC6`, ícone e texto em `#2A1C13`, acção em `#513B2D`.
- **Selo de conclusão:** monograma `#EFDFC6` sobre `#513B2D`, usado no fim do livro.

Não existem, neste âmbito, régua/barra de progresso, marcador de página nem gaveta de tipografia.

## Largura de leitura

- Telemóvel: margem lateral `margin` (20px), 60–70 caracteres por linha no tamanho médio.
- Acima de 600px: conteúdo centrado com largura máxima de 680px; laterais preenchidas com `#EFDFC6`.

## Notas de implementação

- O zoom parte do ajuste à largura (100%) e não tem máximo arbitrário.
- O indicador de página (`14 / 64`) não é uma barra de progresso; não persistir progresso nesta fase.
- Sem leitura offline: cada página exige autorização do servidor.
- Sem compra a partir do estado de acesso não autorizado; essa decisão pertence a M3.
