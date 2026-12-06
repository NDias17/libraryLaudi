# Streak, medalhas e celebração — tokens visuais

> Extensão de [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md) para a M5.
> Usada nas exportações em [`streak-medalhas/`](streak-medalhas/) e a aplicar na implementação de #108.
> Não introduz cores novas: todos os valores derivam de marfim `#F9F5E9`, areia `#EFDFC6`, cacau `#513B2D` e escuro `#2A1C13`.

## Cor

### Base

| Papel | Valor | Uso na M5 |
|---|---|---|
| Marfim | `#F9F5E9` | Fundo do leitor, cartões, folha de celebração, texto sobre cacau |
| Areia | `#EFDFC6` | Cartão de ritmo, discos de medalha bloqueada, folga, esqueletos, fundo do painel |
| Cacau | `#513B2D` | Medalha ganha, acção primária, preenchimento do progresso, foco |
| Escuro | `#2A1C13` | Texto principal, ícones em repouso |

Não há dourado, vermelho, verde ou rosa. A distinção entre medalha ganha e bloqueada faz-se por preenchimento, contorno, ícone e texto — nunca só por cor.

### Tokens semânticos

```css
--streak-ink: #2a1c13;
--streak-muted: rgba(42, 28, 19, 0.62);
--streak-accent: #513b2d;
--streak-surface: #f9f5e9;
--streak-surface-alt: #efdfc6;
--streak-track: rgba(81, 59, 45, 0.14);
--streak-fill: #513b2d;
--streak-border: rgba(81, 59, 45, 0.24);
--streak-border-soft: rgba(81, 59, 45, 0.12);
--streak-grace: #efdfc6;
--streak-focus: #513b2d;

--medal-earned-bg: #513b2d;
--medal-earned-ink: #f9f5e9;
--medal-locked-border: rgba(81, 59, 45, 0.30);
--medal-locked-ink: rgba(42, 28, 19, 0.56);
--medal-next-border: #513b2d;

--celebration-overlay: rgba(42, 28, 19, 0.50);
--celebration-sheet: #f9f5e9;
--celebration-shadow: 0 -14px 44px rgba(42, 28, 19, 0.18);
```

### Estados

| Estado | Tratamento |
|---|---|
| Sequência activa | Número em escuro; etiqueta em cacau; progresso em cacau sobre areia |
| Sem sequência | Emblema de selo tracejado; texto em escuro; sem vermelho nem “0” de falha |
| Folga disponível | Pill cacau com texto marfim |
| Folga guardada | Pill areia sem contorno com texto cacau |
| Folga usada | Pill areia com contorno cacau e texto cacau |
| Medalha ganha | Disco cacau, ícone marfim, anel interior marfim translúcido |
| Medalha bloqueada | Disco transparente, contorno tracejado cacau, ícone escuro a 56% |
| Próxima medalha | Contorno cacau sólido, fundo areia, etiqueta «A seguir» |
| Erro | Ícone e texto escuros sobre areia; sem vermelho |
| Carregamento | Blocos areia/marfim; sem cinzento |

## Tipografia

| Token | Família | Tamanho | Peso | Linha | Uso |
|---|---|---|---|---|---|
| `rhythm-number` | Playfair Display | 48px | 600 | 45px | Número da sequência |
| `rhythm-number-sm` | Playfair Display | 40px | 600 | 41px | Sequência curta/estado vazio |
| `rhythm-kicker` | Plus Jakarta Sans | 9px | 700 | 12px | «O meu ritmo», 0.16em |
| `rhythm-unit` | Plus Jakarta Sans | 10px | 600 | 14px | «dias seguidos» |
| `rhythm-value` | Plus Jakarta Sans | 10.5px | 700 | 14px | «3 de 5 páginas» |
| `rhythm-body` | Plus Jakarta Sans | 9.5px | 400 | 14px | Nota do dia |
| `rhythm-best` | Playfair Display | 17px | 600 | 20px | «23 dias» |
| `medal-name` | Playfair Display | 11px | 600 | 13px | Nome na estante |
| `medal-meta` | Plus Jakarta Sans | 7.5px | 500 | 10px | Data ou progresso |
| `celebration-title` | Playfair Display | 26px | 600 | 30px | Nome da medalha |
| `celebration-copy` | EB Garamond | 14px | 400 | 20px | Texto da celebração |
| `panel-title` | Playfair Display | 28px | 600 | 34px | Cabeçalho do painel |
| `panel-body` | Plus Jakarta Sans | 10px | 400 | 16px | Texto do painel |

O número da sequência usa sempre numerais lining. Em valores pequenos, o UI pode usar Plus Jakarta Sans para evitar o zero oldstyle do Playfair.

## Espaço, forma e elevação

| Token | Valor |
|---|---|
| `rhythm-padding` | 15px 16px 14px |
| `rhythm-radius` | 12px |
| `rhythm-gap` | 8–12px |
| `medal-disc` | 37px (mini), 56px (estante), 76px (celebração) |
| `medal-grid-gap` | 8px |
| `celebration-radius` | 18px 18px 0 0 |
| `celebration-max-height` | 400px em telemóvel |
| `touch-target` | 44×44px |
| `focus-ring` | 2px `#513B2D`, offset 2px |
| `shadow-card` | `0 8px 30px rgba(42, 28, 19, 0.06)` |
| `shadow-sheet` | `0 -14px 44px rgba(42, 28, 19, 0.18)` |

O cartão de ritmo tem um arco decorativo de 1px em cacau a 12%; não é conteúdo nem indicador de progresso.

## Componentes

| Componente | Especificação |
|---|---|
| **Cartão «O meu ritmo»** | Marfim sobre areia, contorno areia, raio 12, padding 15–16. Cabeçalho, número, maior sequência, hoje, folga e faixa de medalhas. |
| **Número da sequência** | Playfair 48/45; etiqueta «dias seguidos» em duas linhas; «Maior» em maiúsculas pequenas. |
| **Progresso do dia** | Linha de 3px, fundo `--streak-track`, preenchimento `--streak-fill`; fracção textual sempre presente. |
| **Pill de folga** | Raio 999, altura 20–22, texto 8.5/700. Disponível: cacau/marfim. Guardada: areia/cacau sem contorno. Usada: areia/cacau com contorno. |
| **Faixa de medalhas** | Cinco discos de 37px; nome em 8px; ganho, bloqueado ou próximo. |
| **Chip do leitor** | Pill de 26px de altura, contorno cacau a 26%, fundo areia a 60%, ícone de chama de 12px e «7 dias». |
| **Toast do leitor** | Pill marfim, contorno areia, sombra suave, 9px/600, `aria-live="polite"`; não bloqueia a página. |
| **Cartão de medalha** | 2 colunas em telemóvel; disco 34px, nome 11px, meta 7.5px; raio 10; altura mínima 92. |
| **Folha de celebração** | Fundo marfim, raio 18, largura total, altura 400; selo 76px; papelinhos estáticos em areia/cacau; sem loop. |
| **Esqueleto** | Blocos areia/marfim com a mesma altura do cartão; sem salto de layout; rótulo «A carregar o teu ritmo…». |
| **Erro** | Cartão areia, ícone circular, título Playfair, corpo 9.5/15, acção primária; leitura continua disponível. |
| **Painel Filament** | Fundo areia, cartões marfim, contorno areia, inputs marfim; sidebar cacau com texto marfim; sem cinzentos. |

## Movimento

| Token | Valor | Uso |
|---|---|---|
| `motion-chip` | 240ms ease-out | Actualização do chip/número |
| `motion-toast-in` | 180ms ease-out | Entrada do toast |
| `motion-toast-out` | 150ms ease-in | Saída do toast |
| `motion-sheet` | 320ms cubic-bezier(0.2, 0.8, 0.2, 1) | Entrada da celebração |
| `motion-confetti` | 900ms ease-out, uma vez | Papelinhos da celebração |
| `motion-reduced` | 0ms | `prefers-reduced-motion: reduce` |

Regras:

- Nada anima em loop.
- Sem som e sem háptica obrigatória.
- Em movimento reduzido, a celebração aparece sem papelinhos, sem escala e sem deslize; o conteúdo e o foco mantêm-se.
- A mudança de número não usa contagem animada; evita transformar leitura em slot machine.

## Contraste e toque

- Texto principal escuro sobre marfim ou areia; marfim sobre cacau.
- Texto secundário a 62% de escuro sobre marfim/areia; nunca abaixo de 56%.
- Ícones de medalha bloqueada a 56% com contorno tracejado; a etiqueta textual é obrigatória.
- Todos os alvos de toque têm 44×44px, mesmo quando o disco visual é 34–37px.
- O foco de teclado é um anel de 2px cacau com offset 2px.
