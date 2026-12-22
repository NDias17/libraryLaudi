# Validação da M7 — landing, SEO e desempenho

> Issue: [#115](https://github.com/NDias17/libraryLaudi/issues/115) · Marco: M7 · Data: 2026-12-09
> Base de código: `dev` em `5b1aa30`, com a correção de título encontrada nesta validação.

## 1. Objectivo

Validar a M7 ponta a ponta — landing, páginas públicas, conteúdo dinâmico,
fallback, SEO técnico, acessibilidade e orçamento de desempenho — em mobile e
desktop, e registar a evidência em `docs/qa/landing/validacao/`.

Toda a evidência foi gerada pela aplicação real: build de produção, SSR,
router de evidência com gzip/cache, SQLite de QA e browser Chromium. Os dados
são fictícios e identificados como QA; nenhum texto, contacto, preço, imagem ou
documento legal da Laura foi inventado.

## 2. Ambiente

| Item | Valor |
| --- | --- |
| Servidor | `http://127.0.0.1:8127` — `php -S` com `scripts/evidence-router.php` (gzip e cache) |
| Base | `dev` em `5b1aa30` + correção de título deste PR |
| Base de dados | SQLite `database/qa.sqlite`, recriada com `migrate:fresh` |
| Build | `npm run build` (assets de produção + bundle SSR) |
| SSR | `node bootstrap/ssr/ssr.js` em `127.0.0.1:13714` |
| Browser | Google Chrome 158.0.8127.36, headless |
| Automação | Playwright 1.65.2, Node 24.22.3 |
| Desempenho | Lighthouse 13.7.0, mobile por omissão |
| Viewports | 390×844 DPR 2 (mobile), 1280×1000 e 1440×900 (desktop), 1024×900 (tablet) |
| Contas | `leitor@`, `leitor2@`, `admin@`, `developer@laudi.test` — palavra-passe `qa-password` |
| Livros | 3 publicados (`a-luz-antes-do-espelho`, `pele-memoria`, `traco-e-silencio`) e 1 rascunho (`rascunho-nao-indexar`) |

O `vendor` e o `node_modules` são os do checkout principal; não há worktree
separado. O `public/storage` é a ligação simbólica normal do Laravel.

## 3. Cenário de QA

`scripts/qa/landing-seed.php` prepara três estados, sempre pelos modelos reais:

| Estado | O que muda | Para provar |
| --- | --- | --- |
| `fallback` | Sem overrides de `SiteContent`; 3 livros publicados | Fallbacks de copy, «Preço a confirmar», «Contacto em preparação» e ordem cronológica |
| `configured` | Hero, meta description do catálogo, `prices_validated = true` e ordem de destaques | Conteúdo do painel chega à landing, ao catálogo e ao SEO |
| `empty` | Todos os livros em rascunho | Mensagens editoriais de estado vazio na landing e no catálogo |

Os títulos, descrições e capas dizem «QA»; as capas são geradas localmente com
GD, sem imagens de terceiros. O seed termina sempre em `fallback`, mesmo que o
guião falhe.

## 4. Matriz de validação

Os 30 cenários de browser estão em
[`qa/landing/validacao/resultados-browser.json`](qa/landing/validacao/resultados-browser.json);
todos passaram.

| Cenário | Resultado | Evidência | Observações |
| --- | --- | --- | --- |
| Landing mobile: hero, CTAs e três livros | **PASS** | [`01-landing-mobile.png`](qa/landing/validacao/01-landing-mobile.png) | Hero e CTAs acima da dobra; 3 cartões; sem scroll horizontal a 390 px. |
| Landing desktop: grelha editorial | **PASS** | [`02-landing-desktop.png`](qa/landing/validacao/02-landing-desktop.png) | 1280 px, 3 livros em linha; sem overflow. |
| Tablet e desktop largo | **PASS** | `resultados-browser.json` | Sem scroll horizontal a 1024 e 1440 px. |
| Catálogo mobile e desktop | **PASS** | [`03-catalogo-mobile.png`](qa/landing/validacao/03-catalogo-mobile.png), [`04-catalogo-desktop.png`](qa/landing/validacao/04-catalogo-desktop.png) | 3 livros, «Preço a confirmar», canonical correcto. |
| Página de livro mobile e desktop | **PASS** | [`05-livro-mobile.png`](qa/landing/validacao/05-livro-mobile.png), [`06-livro-desktop.png`](qa/landing/validacao/06-livro-desktop.png) | Título, chips de páginas, «Ler degustação», barra de compra e JSON-LD `Book`. |
| FAQ com `aria-expanded` | **PASS** | [`07-faq-aberto-mobile.png`](qa/landing/validacao/07-faq-aberto-mobile.png) | Abre e fecha; a resposta vazia mostra «Resposta em preparação.», sem inventar políticas. |
| Menu móvel | **PASS** | [`08-menu-aberto-mobile.png`](qa/landing/validacao/08-menu-aberto-mobile.png) | Abre e fecha com `aria-expanded` e rótulos acessíveis. |
| Imagens carregadas e sem erros de JavaScript | **PASS** | `resultados-browser.json` | Capas reais carregadas; nenhum erro de página ou pedido local. |
| SSR sem JavaScript | **PASS** | [`13-ssr-sem-javascript.png`](qa/landing/validacao/13-ssr-sem-javascript.png) | Hero, «Como funciona» e FAQ no HTML inicial. |
| Movimento reduzido | **PASS** | [`14-movimento-reduzido-mobile.png`](qa/landing/validacao/14-movimento-reduzido-mobile.png) | `animation-name: none`; conteúdo estático e legível. |

### 4.1 Conteúdo dinâmico e fallback

| Cenário | Resultado | Evidência | Observações |
| --- | --- | --- | --- |
| Fallback de preços e contacto | **PASS** | `01-landing-mobile.png`, `03-catalogo-mobile.png` | «Preço a confirmar» em todos os cartões; «Contacto em preparação»; nenhum número ou preço inventado. |
| Hero e ordem dos destaques do painel | **PASS** | [`09-conteudo-configurado-mobile.png`](qa/landing/validacao/09-conteudo-configurado-mobile.png), [`10-conteudo-configurado-desktop.png`](qa/landing/validacao/10-conteudo-configurado-desktop.png) | O título configurado aparece; a ordem `pele-memoria` → `a-luz-antes-do-espelho` → `traco-e-silencio` é respeitada. |
| Preços validados | **PASS** | `09-conteudo-configurado-mobile.png` | Com `prices_validated = true`, aparecem 28 000, 32 000 e 35 000 Kz; a nota desaparece. |
| Meta description do catálogo | **PASS** | [`seo/biblioteca.html`](qa/landing/validacao/seo/biblioteca.html) | Vem de `site.catalog_meta_description`. |
| Estado vazio da landing | **PASS** | [`11-estado-vazio-landing-mobile.png`](qa/landing/validacao/11-estado-vazio-landing-mobile.png) | «A biblioteca está a ser preparada.»; sem cartões. |
| Estado vazio do catálogo | **PASS** | [`12-estado-vazio-catalogo-mobile.png`](qa/landing/validacao/12-estado-vazio-catalogo-mobile.png) | «Ainda não há livros publicados»; sem cartões. |

### 4.2 SEO técnico

As respostas cruas (sem JavaScript) estão em
[`qa/landing/validacao/seo/`](qa/landing/validacao/seo/).

| Cenário | Resultado | Evidência | Observações |
| --- | --- | --- | --- |
| Meta tags, canonical, OG/Twitter na landing | **PASS** | `seo/home.html` | Um único `<title>`; `index, follow`; canonical na raiz; JSON-LD `Organization` sem `logo` enquanto não houver ficheiro. |
| Catálogo indexável | **PASS** | `seo/biblioteca.html` | `index, follow`, canonical `/biblioteca`, description do painel. |
| Página de livro indexável com `Book` | **PASS** | `seo/livro.html` | `index, follow`, canonical do livro, `og:type=book`, JSON-LD `Book` com `bookFormat` EBook e imagem da capa. |
| Áreas privadas com `noindex` | **PASS** | `seo/dashboard.html`, `seo/minha-biblioteca.html`, `seo/notas.html` | `noindex, nofollow` no HTML inicial, mesmo sem SSR. |
| Área privada com um único título após hidratar | **PASS** | `resultados-browser.json` | O fallback «Laudi Maison» é substituído por «A minha conta - Laudi Maison», sem duplicar a tag. |
| `sitemap.xml` | **PASS** | `seo/sitemap.xml` | Landing, catálogo e apenas os 3 livros publicados; o rascunho fica de fora. |
| `robots.txt` | **PASS** | `seo/robots.txt` | Bloqueia painel, leitor, notas, compras, conta e autenticação; aponta o sitemap. |
| Estado vazio no sitemap | **PASS** | `resultados-browser.json` | Sem livros, o sitemap mantém apenas landing e catálogo. |

## 5. Defeito encontrado e corrigido

A validação encontrou um defeito real de SEO que a evidência da #113 não tinha
apanhado: as páginas públicas serviam **dois elementos `<title>`**.

```html
<title inertia>Laudi Maison</title>
<title data-inertia>Laudi Maison — Biblioteca digital de beleza - Laudi Maison</title>
```

O `<title>` fixo do `app.blade.php` e o título emitido pelo SSR coexistiam, e o
sufixo do site era aplicado duas vezes. Na prática, o crawler via primeiro o
título genérico, e os títulos das páginas de livro ficavam «… — Laudi Maison -
Laudi Maison».

A correção:

- `resources/views/app.blade.php` só inclui o `<title>` de fallback nas páginas
  sem SSR; nas páginas públicas o título vem do `@inertiaHead`, evitando a
  duplicação. As páginas privadas mantêm um fallback que o Inertia substitui
  depois de hidratar (verificado com um único título no dashboard).
- `resources/js/app.tsx` e `resources/js/ssr.tsx` só acrescentam « - Laudi
  Maison» quando o título ainda não contém o nome do site.

O resultado servido passou a ser um único título por página: «Laudi Maison —
Biblioteca digital de beleza», «Biblioteca — Laudi Maison» e «Pele, Memória —
Laudi Maison». A verificação de um único `<title>` e da ausência do sufixo
duplicado ficou na matriz do browser e no HTML guardado.

Não foi encontrado nenhum defeito de produto na landing, no catálogo, na página
de livro ou no leitor público.

### 5.1 Bloqueio de QA corrigido

O router de evidência servia `/storage/...` como HTML porque `public/storage` é
uma ligação simbólica e o `realpath` saía de `public/`. O router passou a aceitar
explicitamente `storage/app/public` e a aplicar cache a esses ficheiros. Não é
uma alteração de produção; sem ela, as capas apareciam quebradas e a medição de
desempenho não era representativa.

### 5.2 Seed de QA fail-closed

O seed confiava em que o operador passasse `DB_DATABASE=database/qa.sqlite`. Sem
essa variável, podia criar ou actualizar as contas `admin@` e `developer@` com a
palavra-passe fixa, alterar livros e apagar todos os `SiteContent` na base normal
da aplicação.

Passou a existir `QaDatabaseGuard`, chamado **antes** de inicializar o Laravel:

- `APP_ENV` tem de ser `local` ou `testing` (com leitura do `.env` como fallback);
- `DB_CONNECTION=sqlite` explícito;
- `DB_DATABASE` definido, dentro de `database/`, com nome `qa*.sqlite` e ficheiro
  existente;
- sem ligações simbólicas e com o caminho canónico do ficheiro directamente em
  `database/`.

Em caso de recusa, o script sai com código 2 e não escreve nada. O teste
`tests/Feature/Qa/LandingSeedGuardTest.php` cobre produção, motor errado, base
ausente ou fora de `database/`, a base normal da aplicação, ficheiro
inexistente e um symlink `database/qa-*.sqlite` para uma SQLite fora da pasta.
Além disso, corre o script real contra uma SQLite com uma linha sentinela e
prova que o ficheiro fica intacto.

## 6. Desempenho

O orçamento formal é o da landing, definido em
[`docs/m7-performance.md`](m7-performance.md): desempenho ≥ 90, acessibilidade
≥ 95, LCP ≤ 2,5 s, CLS ≤ 0,1 e TBT ≤ 300 ms. O critério é a **mediana de seis
execuções consecutivas**, não uma execução isolada.

Medição feita contra o build de produção, com SSR, gzip e cache do router de
evidência, Lighthouse 13.7.0 em mobile (throttling por omissão). As seis
execuções foram feitas depois da correção do título e do rebuild.

| Execução | Desempenho | Acessibilidade | LCP | TBT | CLS |
| --- | --- | --- | --- | --- | --- |
| 1 | 99 | 96 | 1,57 s | 103 ms | 0,002 |
| 2 | 99 | 96 | 1,51 s | 93 ms | 0,002 |
| 3 | 99 | 96 | 1,57 s | 98 ms | 0,002 |
| 4 | 99 | 96 | 0,75 s | 123 ms | 0,001 |
| 5 | 100 | 96 | 0,75 s | 84 ms | 0,002 |
| 6 | 99 | 96 | 1,56 s | 98 ms | 0,002 |
| **Mediana** | **99** | **96** | **1,54 s** | **98 ms** | **0,002** |

Todos os limites são cumpridos. O LCP tem dois patamares (≈0,75 s e ≈1,56 s)
consoante o momento em que a fonte pré-carregada fica disponível; a mediana,
que é o critério, fica bem abaixo de 2,5 s.

Comparação com a medição da #114, no ambiente Windows/OneDrive:

| Métrica | #114 (mediana) | #115 (mediana) |
| --- | --- | --- |
| Desempenho | 96 | **99** |
| Acessibilidade | 95 | **96** |
| LCP | 1,16 s | 1,54 s |
| TBT | 228 ms | **98 ms** |
| CLS | 0 | 0,002 |

Os ambientes não são diretamente comparáveis: a #114 mediu sobre OneDrive e com
o browser do autor aberto; esta validação correu num servidor local dedicado.
O importante é que o orçamento se mantém cumprido e que o TBT desceu para menos
de metade. A acessibilidade subiu de 95 para 96.

### 6.1 Referência: catálogo e livro

Duas execuções cada, com o mesmo build e o mesmo throttling. Não fazem parte do
orçamento formal da M7; ficam registadas para a #115 e para o staging.

| Página | Desempenho | Acessibilidade | LCP | TBT | CLS |
| --- | --- | --- | --- | --- | --- |
| `/biblioteca` | 100 / 99 | 96 | 1,48–1,54 s | 58–65 ms | 0,025 |
| `/biblioteca/pele-memoria` | 100 / 100 | 95 | 1,05–1,13 s | 49–50 ms | 0 |

Ao contrário da medição da #114 (TBT de 680–1 340 ms no catálogo), estas
execuções ficam dentro do orçamento também nas páginas públicas de livro. O
resumo legível por máquina está em
[`qa/landing/validacao/lighthouse.json`](qa/landing/validacao/lighthouse.json);
os relatórios completos do Lighthouse não são versionados.

### 6.2 Efeito do router de evidência

A primeira tentativa de medição e de captura mostrou capas quebradas: o router
servia `/storage/...` como HTML por causa da ligação simbólica de
`public/storage`. A correção em `scripts/evidence-router.php` passou a servir
`storage/app/public` com cache. As medições acima já usam o router corrigido;
sem ele, o LCP e a acessibilidade não seriam representativos.

## 7. Testes automatizados

Executados na raiz do repositório:

```bash
php artisan test \
  tests/Feature/Qa \
  tests/Feature/Landing \
  tests/Feature/Seo \
  tests/Feature/Catalog \
  tests/Feature/SiteContent
```

Resultado: **51 testes, 575 asserções, todos verdes** — guarda do seed de QA,
landing, SEO, catálogo e conteúdo dinâmico. A suite completa passou com
**436 testes, 422 passados e 14 skipped**. Os restantes gates locais também
passaram:

- `vendor/bin/pint --test`
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress`
- `npm run lint`
- `npm run format:check`
- `npm run typecheck`
- `npm run build`

O CI do PR repete estes gates em Ubuntu/MySQL. A correção do título não altera
os testes de props do Inertia; a garantia de um único `<title>` no HTML servido
está na matriz de browser e no `seo/home.html` desta evidência.

## 8. Privacidade e conteúdo

- A landing, o catálogo e as páginas de livro não expõem notas, progresso,
  favoritos, compras ou dados de outra leitora.
- `/dashboard`, `/minha-biblioteca` e `/notas` respondem com `noindex, nofollow`.
- Os dados são de QA: os títulos e descrições dizem «QA» e as capas são geradas
  localmente.
- Não foram inventados logótipo, copy editorial, contactos, preços ou páginas
  legais da Laura. O estado por omissão mostra «Preço a confirmar», «Contacto em
  preparação» e a nota de conteúdo provisório no footer.
- O rascunho criado para a prova nunca aparece no site nem no sitemap.

## 9. Limitações

- As capturas mobile são de Chromium headless com viewport de 390 px, não de um
  telemóvel físico; não havia dispositivo ligado ao ambiente no momento da
  validação. O CSS foi validado a 390, 1024, 1440 e 1280 px.
- O servidor é single-threaded (`php -S`) e serve a partir do disco local; os
  tempos do Lighthouse são melhores do que os do ambiente Windows/OneDrive da
  #114 e não devem ser lidos como números de produção.
- O processo SSR tem de estar monitorizado em produção; se falhar, o Inertia cai
  para render no cliente.
- As capas e os textos são de QA; a validação visual da copy, imagens e preços
  finais continua dependente da Laura (#110, secção 11).
- A série Lighthouse mede a landing e, como referência, o catálogo e a página de
  livro; o orçamento formal da M7 continua a ser o da landing (#114).

## 10. Critérios de aceitação

- [x] Landing e páginas públicas funcionam em mobile/desktop.
- [x] Conteúdo dinâmico e fallback corretos.
- [x] SEO e orçamento de desempenho verificados.
- [x] Capturas e registo existem em `docs/m7-validation.md` e `docs/qa/landing/validacao/`.
- [x] Bloqueios corrigidos/registados — título duplicado corrigido; router de
      evidência ajustado.

## 11. Reprodução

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

# matriz de browser
M7_BASE_URL=http://127.0.0.1:8127 M7_DB=$PWD/database/qa.sqlite \
  node scripts/qa/landing-browser.cjs

# desempenho (seis execuções da landing)
for i in 1 2 3 4 5 6; do
  npx lighthouse http://127.0.0.1:8127/ \
    --only-categories=performance,accessibility \
    --chrome-flags="--headless=new" --output=json \
    --output-path=storage/app/lighthouse-landing-$i.json --quiet
done
```
