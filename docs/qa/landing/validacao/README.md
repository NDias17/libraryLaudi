# Validação da M7 — evidência de QA

> Issue: [#115](https://github.com/NDias17/libraryLaudi/issues/115) · Data: 2026-12-09
> Registo completo em [`docs/m7-validation.md`](../../../m7-validation.md).
> Build de produção servido com SSR, gzip e cache; dados de QA numa SQLite isolada.

Todas as capturas foram feitas na aplicação real, a partir do build de produção
(`npm run build`) e do router de evidência (`scripts/evidence-router.php`), com
conteúdo criado por `scripts/qa/landing-seed.php`. Não são composições do
desenho nem mockups.

## Capturas

| Ficheiro | Ecrã / estado |
| --- | --- |
| `01-landing-mobile.png` | Landing completa em mobile, 390×844 DPR 2, estado de fallback |
| `02-landing-desktop.png` | Landing completa em desktop, 1280×1000 |
| `03-catalogo-mobile.png` | Catálogo em mobile, com «Preço a confirmar» |
| `04-catalogo-desktop.png` | Catálogo em desktop |
| `05-livro-mobile.png` | Página de livro em mobile, com barra de compra e degustação |
| `06-livro-desktop.png` | Página de livro em desktop |
| `07-faq-aberto-mobile.png` | Primeira pergunta da FAQ aberta (`aria-expanded="true"`) |
| `08-menu-aberto-mobile.png` | Menu móvel aberto |
| `09-conteudo-configurado-mobile.png` | Hero e ordem dos destaques definidos no painel; preços validados |
| `10-conteudo-configurado-desktop.png` | O mesmo estado em desktop |
| `11-estado-vazio-landing-mobile.png` | Landing sem livros publicados |
| `12-estado-vazio-catalogo-mobile.png` | Catálogo sem livros publicados |
| `13-ssr-sem-javascript.png` | Landing renderizada pelo SSR com JavaScript desativado |
| `14-movimento-reduzido-mobile.png` | `prefers-reduced-motion: reduce`, sem animações |

### Nota sobre as capturas de página inteira

O Chromium não compõe secções com `content-visibility: auto` que estão fora do
ecrã; uma captura `fullPage` ficaria com blocos em branco. Para a fotografia, o
guião força `content-visibility: visible` e animações desligadas apenas nesse
momento, nas mesmas secções que o utilizador vê ao percorrer a página. O
comportamento animado real está nas capturas de
[`docs/qa/animacoes/`](../../animacoes/README.md), e o caminho com movimento
reduzido está em `14-movimento-reduzido-mobile.png`.

## HTML e respostas cruas

| Ficheiro | Resposta |
| --- | --- |
| `seo/home.html` | `/` com `<title>`, description, canonical, OG/Twitter e JSON-LD `Organization` |
| `seo/biblioteca.html` | `/biblioteca` com canonical e description vinda de `SiteContent` |
| `seo/livro.html` | `/biblioteca/pele-memoria` com tipo `book` e JSON-LD `Book` |
| `seo/dashboard.html` | `/dashboard` autenticado, com `noindex, nofollow` no HTML inicial |
| `seo/minha-biblioteca.html` | `/minha-biblioteca` autenticado, com `noindex, nofollow` |
| `seo/notas.html` | `/notas` autenticado, com `noindex, nofollow` |
| `seo/sitemap.xml` | Landing, catálogo e os três livros publicados; rascunho excluído |
| `seo/robots.txt` | Bloqueios das áreas privadas e `Sitemap:` |
| `resultados-browser.json` | 30 verificações no browser, todas `PASS` |

O HTML foi guardado sem executar JavaScript (pedido HTTP direto), por isso
representa o que um crawler recebe. O `<title>` aparece uma única vez em cada
página pública, sem o sufixo «Laudi Maison» repetido; o defeito encontrado e
corrigido durante esta validação está descrito em
[`docs/m7-validation.md`](../../../m7-validation.md).

## Como foram geradas

```bash
# base de QA isolada
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
  php artisan migrate:fresh --force
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
  php scripts/qa/landing-seed.php fallback

# build de produção e SSR
npm run build
node bootstrap/ssr/ssr.js

# servidor com gzip e cache de assets
APP_URL=http://127.0.0.1:8127 DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
  php -S 127.0.0.1:8127 -t public scripts/evidence-router.php

# matriz de browser (alterna os estados pelo seed e termina em fallback)
M7_BASE_URL=http://127.0.0.1:8127 M7_DB=$PWD/database/qa.sqlite \
  node scripts/qa/landing-browser.cjs
```

Os livros, utilizadores e textos são de QA e dizem «QA» no título, na descrição
ou na capa. Não foram introduzidos logótipo, copy, contactos, preços ou textos
legais da Laura: o estado de fallback mantém «Preço a confirmar» e «Contacto em
preparação», e os preços só aparecem quando `landing.books.prices_validated` é
ativado no cenário `configured`.

O seed é fail-closed: só corre com `APP_ENV` `local`/`testing`,
`DB_CONNECTION=sqlite` e um ficheiro `database/qa*.sqlite` já existente.
Rejeita ligações simbólicas e exige que o caminho canónico do ficheiro fique
directamente em `database/`. Caso contrário, aborta com código 2 antes de
inicializar o Laravel ou escrever na base. O teste `LandingSeedGuardTest` prova
que uma base com uma linha sentinela fica intacta, incluindo através de um
symlink para fora da pasta.
