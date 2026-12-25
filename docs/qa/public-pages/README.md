# Páginas públicas — evidência da #190

Aplicação real com build de produção, SQLite dedicado de QA e Chromium headless.
Livros, contas, avaliações, compras, cupões e textos são fictícios de QA.

O resultado de cada verificação está em [`resultados-browser.json`](resultados-browser.json),
escrito por [`scripts/qa/public-pages-browser.cjs`](../../../scripts/qa/public-pages-browser.cjs):
**106/106 verificações passaram**, **31 capturas** e **12 páginas analisadas com axe-core**
sem violações WCAG 2.0/2.1 A/AA.

## Capturas

As páginas principais foram capturadas em mobile (390×844) e desktop (1280×900).
As capturas usam `prefers-reduced-motion: reduce` para fixar o estado final das
animações; as animações por omissão, o foco visível e os alvos de 44 px são
verificados no mesmo script.

| Ficheiros | Ecrã / estado |
| --- | --- |
| `landing-mobile`, `landing-desktop` | Landing completa, preços por validar e FAQ provisória |
| `landing-configurado-mobile`, `landing-configurado-desktop` | Preços validados, WhatsApp, respostas da FAQ e avaliações |
| `landing-vazio-mobile`, `landing-vazio-desktop` | Estante sem livros publicados |
| `landing-paleta-notas-mobile`, `landing-paleta-amostra-mobile`, `landing-paleta-cupoes-mobile` | Tons da paleta e demonstrações interactivas |
| `landing-menu-mobile` | Menu móvel aberto |
| `catalogo-mobile`, `catalogo-desktop`, `catalogo-pagina-2-desktop` | Grelha, paginação e preços por validar |
| `catalogo-vazio-mobile`, `catalogo-vazio-desktop` | Catálogo sem livros publicados |
| `livro-mobile`, `livro-desktop` | Detalhe público como visitante, com avaliações verificadas |
| `livro-leitor-mobile` | Compra aprovada, favorito, progresso e formulário de avaliação |
| `livro-cupao-mobile` | Cupão disponível e aplicação à compra |
| `livro-rejeitada-mobile` | Compra rejeitada e avaliação própria oculta |
| `livro-preco-validado-desktop` | Detalhe com preço validado |
| `termos-mobile`, `termos-desktop`, `privacidade-mobile`, `privacidade-desktop` | Páginas legais provisórias |
| `404-mobile`, `404-desktop` | Página não encontrada |
| `403-mobile`, `403-desktop` | Sem acesso (leitor em `/painel`) |
| `403-sem-livro-mobile`, `403-sem-livro-desktop` | Acesso a página fora da degustação |

## O que o script verifica

- **Landing:** todos os tons da paleta, marcadores e cores de nota, streak,
  medalhas, degustação, cupões, estante, fita, FAQ, menu móvel, avaliações,
  conteúdo configurado e estado vazio.
- **Catálogo:** 13 livros, 12 cartões por página, paginação e estado vazio.
- **Detalhe:** visitante, leitor com compra aprovada, favorito, progresso,
  cupão aplicado/retirado, compra rejeitada, avaliação oculta, formulário de
  avaliação, barra móvel e placeholder sem capa.
- **Legais e erros:** termos/privacidade, 404, 403 neutro, 403 de página fora da
  degustação e conteúdo SSR sem JavaScript.
- **Acessibilidade e movimento:** axe-core sem violações, foco visível no skip
  link, alvos ≥ 44 px na landing/catálogo mobile, animações activas e
  desligadas com `prefers-reduced-motion`.

## Como repetir

`playwright` e `axe-core` não são dependências do projecto; instala-os sem
alterar o `package.json`.

```bash
npm run build
npm install --no-save playwright axe-core

# Servidor SSR (noutro terminal)
export APP_ENV=local APP_URL=http://127.0.0.1:8193
export DB_CONNECTION=sqlite DB_DATABASE="$PWD/database/qa-public.sqlite"
export CACHE_STORE=file SESSION_DRIVER=file
node bootstrap/ssr/ssr.js

# Aplicação (noutro terminal, com as mesmas variáveis)
touch database/qa-public.sqlite
DB_DATABASE="$PWD/database/qa-public.sqlite" php artisan migrate:fresh --force
php -S 127.0.0.1:8193 -t public scripts/evidence-router.php

node scripts/qa/public-pages-browser.cjs
```

O script alterna os estados `base`, `configured` e `empty` através de
[`scripts/qa/public-pages-seed.php`](../../../scripts/qa/public-pages-seed.php)
e termina no estado `empty`. Para repetir a partir do estado base, volta a
correr o seed com `base`. Se o Chromium não estiver no caminho por omissão do
Playwright, define `PLAYWRIGHT_CHROMIUM_EXECUTABLE`.

O axe não substitui uma revisão com leitor de ecrã nem testes em dispositivos
físicos.
