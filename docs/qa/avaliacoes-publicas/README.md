# Avaliações públicas — evidência da #137

> Issue: [#137](https://github.com/NDias17/libraryLaudi/issues/137) · Data: 2026-12-09
> Aplicação real, build de produção, SQLite de QA, SSR e Chromium headless.

Evidência das médias nos cartões, dos testemunhos da landing, da lista na página
do livro e do estado sem avaliações. Os dados são fictícios e estão marcados
como QA; nenhuma avaliação/testemunho foi inventado para a apresentação.

## Capturas

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-landing-mobile.png` | Landing a 390 px: médias nos três livros, testemunhos visíveis e estado «Ainda sem avaliações» |
| `02-landing-desktop.png` | A mesma landing a 1280 px |
| `03-catalogo-mobile.png` | Catálogo a 390 px: média/contagem nos cartões e estado sem avaliações |
| `04-catalogo-desktop.png` | Catálogo a 1280 px |
| `05-livro-mobile.png` | Página do livro: média `4,5 · 2 avaliações`, comentários e selo «Compra verificada» |
| `06-livro-sem-avaliacoes-mobile.png` | Livro com apenas uma avaliação oculta: mensagem editorial, sem média zero |

A avaliação oculta usada no cenário (`Este comentário está oculto.`) não aparece
em nenhuma captura nem na média.

## Resultados

| Verificação | Resultado |
| --- | --- |
| Matriz de browser | **5/5 PASS** — [`resultados-browser.json`](resultados-browser.json) |
| Suite completa | **494 testes, 480 passados, 14 skipped** |
| Pint / PHPStan / ESLint / Prettier / TypeScript / build | Verdes |

Os testes cobrem médias e contagens, exclusão de avaliações ocultas na landing,
catálogo e página do livro, estado vazio e `aggregateRating`/`review` no JSON-LD
do livro (`tests/Feature/Seo/SeoTest.php`).

### Lighthouse mobile

Seis execuções consecutivas da landing em `http://127.0.0.1:8131`, build de
produção. Relatório em [`lighthouse.json`](lighthouse.json).

| Execução | Desempenho | Acessibilidade | LCP | TBT | CLS |
| --- | --- | --- | --- | --- | --- |
| 1 | 98 | 100 | 0,75 s | 164 ms | 0,002 |
| 2 | 97 | 100 | 1,95 s | 132 ms | 0,002 |
| 3 | 98 | 100 | 1,61 s | 118 ms | 0,002 |
| 4 | 98 | 100 | 1,61 s | 124 ms | 0,002 |
| 5 | 99 | 100 | 0,75 s | 119 ms | 0,002 |
| 6 | 99 | 100 | 0,75 s | 120 ms | 0,001 |
| **Mediana** | **98** | **100** | **1,18 s** | **122 ms** | **0,002** |

O orçamento da M7 é cumprido: desempenho ≥ 90, acessibilidade ≥ 95, LCP ≤ 2,5 s,
TBT ≤ 300 ms e CLS ≤ 0,1.

## SEO

A resposta crua do livro está em
[`seo/livro.html`](seo/livro.html). O JSON-LD `Book` inclui
`aggregateRating` (`ratingValue: 4.5`, `reviewCount: 2`) e `review` apenas com as
avaliações visíveis; a avaliação oculta não entra. Sem avaliações visíveis,
ambos são omitidos.

## Acessibilidade

O Lighthouse apanhou inicialmente duas regressões: `aria-label` num `span` sem
role e o contraste da nota provisória do footer. Corrigido com `role="img"` nas
estrelas e `text-[#2A1C13]/75` na nota; a acessibilidade passou de 91 para 100.

A revisão apontou ainda que uma média de 4,5 era arredondada para cinco estrelas.
As estrelas passaram a ser preenchidas proporcionalmente (`data-fill` = 90% para
4,5), sem arredondar a representação para cima.

## Como foi gerado

```bash
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-reviews.sqlite \
  php artisan migrate --force
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-reviews.sqlite \
  APP_URL=http://127.0.0.1:8131 php scripts/qa/reviews-public-seed.php

npm run build
node bootstrap/ssr/ssr.js
APP_URL=http://127.0.0.1:8131 DB_CONNECTION=sqlite \
  DB_DATABASE=database/qa-reviews.sqlite \
  php -S 127.0.0.1:8131 -t public scripts/evidence-router.php

M6_BASE_URL=http://127.0.0.1:8131 node scripts/qa/reviews-public-browser.cjs

for i in 1 2 3 4 5 6; do
  npx lighthouse http://127.0.0.1:8131/ \
    --only-categories=performance,accessibility \
    --chrome-flags="--headless=new" --output=json \
    --output-path=storage/app/lighthouse-landing-$i.json --quiet
done
```

O seed é fail-closed e usa o `QaDatabaseGuard`; as capas são geradas localmente.

## Limitações

- Capturas mobile em Chromium headless a 390 px, não em telemóvel físico.
- Os textos dos testemunhos são de QA; a copy final depende da Laura.
- A landing usa `content-visibility`/animações; para a captura full-page as
  secções foram compostas estaticamente, como na evidência da M7.
