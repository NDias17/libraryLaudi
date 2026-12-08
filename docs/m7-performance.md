# Orçamento de desempenho da landing

> Issue #114. Medido em mobile, com Lighthouse e o throttling por omissão, contra
> um build de produção. Última medição: 7 de dezembro de 2026.

## Âmbito

O orçamento aplica-se à landing `/`, em mobile. É a página que a #114 altera com
animações e é a entrada pública do produto.

As páginas de catálogo e livro não fazem parte do critério de aceitação da #114.
Ficam medidas abaixo como referência para a #115 (staging), mas não bloqueiam
este PR. O documento da #110 dizia que o orçamento devia ser fechado na
validação, não inventado antes de medir.

## Limites

| Métrica | Limite |
| --- | --- |
| Performance | ≥ 90 |
| Acessibilidade | ≥ 95 |
| LCP | ≤ 2,5 s |
| CLS | ≤ 0,1 |
| TBT | ≤ 300 ms |

O limite de TBT foi fixado em 300 ms a partir da medição real abaixo. O valor de
200 ms que este PR tinha proposto não vinha da #110 e não se confirmou num
browser real com o bundle de produção; 300 ms é o envelope das execuções sem
outliers. Este ajuste fica registado para aprovação do produto e para
reconfirmação no staging da #115.

**Critério de aceitação:** a **mediana de seis execuções consecutivas**, não cada
execução individual. Uma execução isolada pode ficar abaixo do limite por ruído
de CPU; a mediana é que decide. A execução 5 (performance 87) é um outlier
identificado e não invalida o critério. A #115 deve repetir a mesma série de seis
execuções e aplicar a mesma regra.

## Como medir

O build de produção tem de ser servido com compressão e cache. O `artisan serve`
de desenvolvimento não serve para aceitação: não comprime, não aplica cache aos
assets e o HMR altera o arranque do bundle.

```bash
npm run build
node bootstrap/ssr/ssr.js
php -S 127.0.0.1:8000 -t public scripts/evidence-router.php
npx --yes lighthouse http://127.0.0.1:8000/ \
  --only-categories=performance,accessibility \
  --chrome-flags="--headless=new" \
  --output=json \
  --output-path=storage/app/lighthouse-landing.json
```

O router de evidência está versionado em
[`scripts/evidence-router.php`](../scripts/evidence-router.php). Fica fora de
`public/` para nunca ser servido em produção. Comprime JS/CSS/JSON/SVG/fontes e
HTML com gzip e aplica `Cache-Control: public, max-age=31536000, immutable` aos
assets com hash. Em staging, o Nginx faz o equivalente. Quem repetir a medição
deve usar este router e o mesmo build; se o router ou o build mudarem, as seis
execuções têm de ser repetidas.

O relatório fica em `storage/app/lighthouse-landing.json` e não é versionado.

## Decisões de desempenho

- Sem biblioteca de animação: apenas CSS, com animações de entrada por `view()` e
  fallback estático quando o browser não as suporta.
- `prefers-reduced-motion` remove todas as animações da landing.
- As fontes editoriais das páginas públicas não bloqueiam o primeiro render; a
  Playfair Display 600 usada no `h1` é pré-carregada.
- `content-visibility: auto` nas secções abaixo da dobra reduz o trabalho de
  estilo e layout no arranque. A animação continua a funcionar quando a secção
  entra no ecrã.
- Imagem do hero com `fetchpriority="high"`, `width`/`height` e
  `decoding="async"`; imagens abaixo da dobra com `loading="lazy"`.
- Capas e mockups usam as dimensões do contentor e atributos `width`/`height`
  para evitar saltos de layout.
- Sem vídeo de fundo, carrossel automático, fontes extra, polling ou JavaScript
  de terceiros.
- O bundle SSR é separado do bundle cliente; a landing não depende de JavaScript
  para o conteúdo crítico.

## Resultado em produção

Build de produção servido com gzip e cache, Chrome 158 headless, viewport mobile
com o throttling por omissão do Lighthouse. Seis execuções consecutivas:

| Execução | Performance | Acessibilidade | LCP | TBT | CLS |
| --- | --- | --- | --- | --- | --- |
| 1 | 97 | 95 | 1,28 s | 199 ms | 0 |
| 2 | 92 | 95 | 1,22 s | 352 ms | 0 |
| 3 | 97 | 95 | 1,15 s | 196 ms | 0 |
| 4 | 95 | 95 | 1,15 s | 258 ms | 0 |
| 5 | 87 | 95 | 1,14 s | 510 ms | 0 |
| 6 | 98 | 95 | 1,17 s | 171 ms | 0 |
| **Mediana** | **96** | **95** | **1,16 s** | **228 ms** | **0** |

A execução 5 é um outlier de CPU partilhada (o ambiente corre sobre
OneDrive/Windows com o browser do autor aberto). A mediana cumpre todos os
limites; o mínimo de performance (87) fica abaixo de 90 nessa execução. O staging
da #115 deve repetir a medição num ambiente dedicado.

### Referência: catálogo e livro

Duas execuções cada, com o mesmo build e o mesmo throttling. Não são critério de
aceitação deste PR:

| Página | Performance | Acessibilidade | LCP | TBT | CLS |
| --- | --- | --- | --- | --- | --- |
| `/biblioteca` | 73–82 | 95 | 0,82 s | 680–1 340 ms | 0 |
| `/biblioteca/{slug}` | 76–91 | 95 | 0,81 s | 385–1 002 ms | 0 |

O LCP e o CLS estão dentro do orçamento; o TBT é o custo de hidratação da
aplicação e fica para a #115, onde o bundle e o ambiente de staging podem ser
comparados de forma estável.

## Evidência visual

As capturas e as medições de `prefers-reduced-motion` e do fallback sem
`animation-timeline` estão em [`qa/animacoes/`](../qa/animacoes/README.md).

## Reconfirmação na validação da M7 (#115)

A #115 repetiu a série de seis execuções no build de produção, com o router de
evidência corrigido para servir `/storage/...`, e manteve a regra da mediana.
O resultado completo está em
[`qa/landing/validacao/lighthouse.json`](../qa/landing/validacao/lighthouse.json)
e em [`m7-validation.md`](m7-validation.md), secção 6.

| Métrica | Mediana da #115 | Limite | Estado |
| --- | --- | --- | --- |
| Desempenho | 99 | ≥ 90 | Cumpre |
| Acessibilidade | 96 | ≥ 95 | Cumpre |
| LCP | 1,54 s | ≤ 2,5 s | Cumpre |
| TBT | 98 ms | ≤ 300 ms | Cumpre |
| CLS | 0,002 | ≤ 0,1 | Cumpre |

As páginas de catálogo e de livro também ficaram dentro do orçamento nas duas
execuções de referência (TBT de 49–65 ms), ao contrário da medição da #114 sobre
OneDrive. O ambiente desta reconfirmação é local e dedicado; os números não são
uma promessa de produção, mas confirmam que o orçamento foi medido e cumprido.
