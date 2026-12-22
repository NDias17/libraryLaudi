# SEO técnico — evidência de QA

HTML real servido pela aplicação com o build de produção (`npm run build`), SSR
activo e dados de QA numa base SQLite. Os ficheiros `.html`, `.xml` e `.txt` são
as respostas cruas do servidor (sem execução de JavaScript) — por isso também
servem como prova do que um crawler vê.

| Ficheiro | Resposta |
| --- | --- |
| `home.html` | `/` com `<title>`, description, canonical, OG/Twitter e JSON-LD `Organization` |
| `biblioteca.html` | `/biblioteca` com canonical, OG e description vinda de `SiteContent` |
| `livro.html` | `/biblioteca/a-luz-antes-do-espelho` com tipo `book` e JSON-LD `Book` |
| `dashboard.html` | `/dashboard` autenticado, com `<meta name="robots" content="noindex, nofollow">` no HTML inicial |
| `sitemap.xml` | Landing, catálogo e apenas os livros publicados |
| `robots.txt` | Bloqueios das áreas privadas e `Sitemap:` |

## O que foi confirmado

- O `<head>` inicial (SSR) contém todas as meta tags; não depende de JavaScript.
- O JSON-LD é serializado no servidor com `JSON_HEX_TAG`, `JSON_HEX_AMP`,
  `JSON_HEX_APOS` e `JSON_HEX_QUOT`. Um título/descrição com `</script>` não
  fecha o bloco; o teste `SeoTest::test_the_json_ld_is_serialised_without_allowing_script_injection`
  cobre o caso.
- A `Organization` da home omite `logo` quando não há logótipo configurado.
- O `sitemap.xml` inclui um livro publicado e exclui o Ebook em rascunho
  `rascunho-nao-indexar` criado para esta prova.
- A página privada `/dashboard` recebe `noindex, nofollow` no HTML inicial,
  mesmo sendo renderizada no cliente (está em `withoutSsr`).

## Correção encontrada durante a evidência

O `public/robots.txt` por omissão do Laravel (`User-agent: *` / `Disallow:`)
era servido antes da rota `/robots.txt` e tornava o controlador inútil em
qualquer servidor que sirva estáticos. O ficheiro foi removido; a rota passa a
ser a única fonte do `robots.txt`.

## Como foi gerado

```bash
npm run build
node bootstrap/ssr/ssr.js
DB_CONNECTION=sqlite DB_DATABASE=database/evidence.sqlite php artisan serve --port=8127
curl -s http://127.0.0.1:8127/ -o docs/qa/seo/home.html
curl -s http://127.0.0.1:8127/biblioteca -o docs/qa/seo/biblioteca.html
curl -s http://127.0.0.1:8127/biblioteca/a-luz-antes-do-espelho -o docs/qa/seo/livro.html
curl -s http://127.0.0.1:8127/sitemap.xml -o docs/qa/seo/sitemap.xml
curl -s http://127.0.0.1:8127/robots.txt -o docs/qa/seo/robots.txt
```

O `dashboard.html` foi obtido com sessão autenticada (leitora `qa@laudi.local`)
e um pedido HTTP sem JavaScript, depois do login pela interface real.

Os Ebooks, a leitora e o rascunho são dados de QA; nenhum dado pessoal real está
versionado.
