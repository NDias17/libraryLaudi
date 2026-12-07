# Animações da landing — evidência de QA

Capturas da landing real da #114, servida a partir do build de produção
(`npm run build`), com SSR e dados de QA. Não são composições do desenho nem um
mock de componente.

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-animacao-entrada.png` | Secção «Como funciona» a entrar no ecrã: `opacity: 0.38`, `translateY(11px)` |
| `01-animacao-assente.png` | A mesma secção depois de entrar: `opacity: 1`, sem transformação |
| `02-reduced-motion-entrada.png` | Com `prefers-reduced-motion: reduce`: sem animação, opacidade 1 à entrada |
| `02-reduced-motion-assente.png` | O mesmo estado, com a secção assente |
| `03-fallback-sem-scroll-entrada.png` | Fallback para browsers sem `animation-timeline: view()`: conteúdo estático e visível |
| `03-fallback-sem-scroll-assente.png` | O mesmo estado, com a secção assente |
| `04-desktop-entrada.png` | Desktop 1280×1000, secção a entrar |
| `04-desktop-assente.png` | Desktop 1280×1000, secção assente |
| `medicoes.json` | Valores de `opacity`, `transform`, `animation-name` e `animation-timeline` lidos do browser |

## Como foram geradas

- Chrome 158 headless via Playwright, viewport 390×844 DPR 2 (mobile) e
  1280×1000 DPR 2 (desktop).
- A página foi carregada em `/` e a secção `#como-funciona` foi colocada na
  entrada do viewport (para a animação de `view()` ficar a meio) e depois no
  topo.
- `prefers-reduced-motion` foi emulado pelo browser.
- O fallback foi forçado com `animation: none` na folha de estilos em runtime,
  porque o Chrome 158 já suporta `animation-timeline: view()`. O resultado é o
  mesmo caminho que um browser sem suporte percorre: a regra dentro de
  `@supports (animation-timeline: view())` não se aplica e a secção fica
  estática.
- As capturas usam `Page.captureScreenshot` via CDP para não desativar nem
  avançar a animação antes do screenshot.

## Valores medidos

| Estado | `animation-name` | `animation-timeline` | Entrada (`opacity` / `transform`) | Assente |
| --- | --- | --- | --- | --- |
| Normal | `landing-rise` | `view()` | `0.379` / `translateY(11.18px)` | `1` / `none` |
| `prefers-reduced-motion` | `none` | `auto` | `1` / `none` | `1` / `none` |
| Fallback forçado | `none` | `auto` | `1` / `none` | `1` / `none` |
| Desktop normal | `landing-rise` | `view()` | `0.663` / `translateY(6.07px)` | `1` / `none` |

As capturas acompanham o PR; os testes automatizados e a medição Lighthouse em
[`docs/m7-performance.md`](../../m7-performance.md) são a validação principal.
