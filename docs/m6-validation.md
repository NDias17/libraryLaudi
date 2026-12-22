# Validação da M6 — avaliações e cupões

> Issue: [#140](https://github.com/NDias17/libraryLaudi/issues/140) · Marco: M6 · Data: 2026-12-10
> Base de código: `dev` em `0dd7ad3` (depois de #146).

## 1. Objectivo

Validar a M6 ponta a ponta numa matriz mobile/desktop:

- avaliações: elegibilidade, uma por leitora, selo de compra, média, ocultar e
  repor, estados vazios e sanitização de HTML/script;
- cupões: regra configurada, emissão na publicação, notificação, carteira,
  reserva, aprovação/consumo, rejeição/cancelamento/libertação, expiração e uso
  único;
- isolamento entre leitoras e comportamento de `admin`/`developer`;
- revisão do orçamento de desempenho da landing depois de acrescentar estrelas.

Toda a evidência foi produzida pela aplicação real, com um cenário
determinístico criado por [`scripts/qa/m6-seed.php`](../scripts/qa/m6-seed.php)
e um guião de browser em
[`scripts/qa/m6-browser.cjs`](../scripts/qa/m6-browser.cjs).

## 2. Ambiente

| Item                    | Valor                                                                                            |
| ----------------------- | ------------------------------------------------------------------------------------------------ |
| Sistema                 | Linux, ambiente local dedicado (sem outros browsers de QA a competir por CPU)                    |
| Base de código          | `dev` em `0dd7ad3`                                                                               |
| Base de dados           | SQLite `database/qa-m6.sqlite`, recriada com `migrate:fresh`                                     |
| PHP                     | 8.5.0 (NTS, x86_64-linux-musl-gcc)                                                               |
| Node                    | 24.22.3                                                                                          |
| Browser                 | Chrome 158.0.8127.36 via Playwright                                                              |
| Lighthouse              | 13.7.0, mobile, `throttlingMethod=simulate`                                                      |
| Servidor de browser     | `php -S` com `scripts/evidence-router.php` em `http://127.0.0.1:8132`                            |
| Servidor de performance | `php -S` com `scripts/evidence-router.php` em `http://127.0.0.1:8133` e SSR em `127.0.0.1:13714` |
| Conta principal         | `leitor@laudi.test`                                                                              |
| Staff                   | `admin@laudi.test`, `developer@laudi.test`                                                       |
| Palavra-passe           | `qa-password`                                                                                    |

A base é isolada e o seed é fail-closed: o `QaDatabaseGuard` só aceita SQLite
`database/qa*.sqlite` em `local`/`testing`. O cenário não define dados de
pagamento: as variáveis `PURCHASE_PAYMENT_*` e `PURCHASE_SUPPORT_*` ficam vazias
para a interface mostrar o aviso provisório e não inventar contactos da Laura.

## 3. Cenário de QA

O cenário completo está em [`qa/m6/cenario.json`](qa/m6/cenario.json). Foram
criados nove Ebooks: dois para avaliações, cinco para estados de cupão/compra,
um para ebook já possuído e um rascunho com páginas para publicar.

| Leitora                | Papel no cenário                                                        |
| ---------------------- | ----------------------------------------------------------------------- |
| `leitor@laudi.test`    | Compra `qa-m6-rituais`, avalia, gere a carteira e aplica o cupão de 20% |
| `leitor2@laudi.test`   | Não tem cupões; confirma o isolamento e não vê a avaliação oculta       |
| `leitor3@laudi.test`   | Sem compra nem progresso; confirma a inelegibilidade para avaliar       |
| `admin@laudi.test`     | Modera avaliações, aprova/rejeita compras, edita regras e publica       |
| `developer@laudi.test` | Consulta regras e avaliações sem editar nem ver dados ocultos           |

As regras de cupão activas são 5, 10 e 20 dias (10%, 15% e 20%). A leitora
principal tem a medalha de 20 dias, pelo que recebe cupões de 20%.

## 4. Matriz de validação

Resultado completo em
[`qa/m6/resultados-browser.json`](qa/m6/resultados-browser.json): **35 PASS,
0 FAIL, 28 capturas**.

### 4.1 Avaliações

| Cenário                                                   | Resultado | Evidência                                                                                                            | Observações                                                                                |
| --------------------------------------------------------- | --------- | -------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------ |
| Landing: testemunhos, média 4,5 e estrelas fraccionárias  | **PASS**  | [`01-landing-mobile.png`](qa/m6/01-landing-mobile.png), [`02-landing-desktop.png`](qa/m6/02-landing-desktop.png)     | Média desenhada a 90%, sem arredondar para 5; comentário oculto excluído.                  |
| Catálogo mobile e desktop: média, contagem e estado vazio | **PASS**  | [`03-catalogo-mobile.png`](qa/m6/03-catalogo-mobile.png), [`04-catalogo-desktop.png`](qa/m6/04-catalogo-desktop.png) | «4,5 · 2 avaliações» e «Ainda sem avaliações»; sem overflow horizontal.                    |
| Livro: avaliações visíveis, média e selo de compra        | **PASS**  | [`05-livro-avaliacoes-mobile.png`](qa/m6/05-livro-avaliacoes-mobile.png)                                             | Duas avaliações, selo «Compra verificada» e média 4,5.                                     |
| Livro só com avaliação oculta: estado vazio               | **PASS**  | [`06-livro-sem-avaliacoes-mobile.png`](qa/m6/06-livro-sem-avaliacoes-mobile.png)                                     | Mensagem editorial, sem média zero nem conteúdo oculto.                                    |
| Leitora sem compra/progresso: inelegível                  | **PASS**  | [`09-inelegivel-mobile.png`](qa/m6/09-inelegivel-mobile.png)                                                         | «Lê uma amostra ou compra este Ebook para poderes avaliar.»; sem formulário.               |
| Uma avaliação por leitora: editar em vez de criar segunda | **PASS**  | [`07-formulario-avaliacao-mobile.png`](qa/m6/07-formulario-avaliacao-mobile.png), resultado JSON                     | Edição substitui a anterior; a contagem pública continua em 2.                             |
| Comentário com link é recusado                            | **PASS**  | Resultado JSON                                                                                                       | Erro «O comentário não pode conter links.».                                                |
| HTML/script não executa                                   | **PASS**  | [`26-xss-comentario-mobile.png`](qa/m6/26-xss-comentario-mobile.png)                                                 | `<img onerror>` e `<script>` são removidos; o texto do script fica escapado e não executa. |
| Autora vê o motivo da ocultação                           | **PASS**  | [`08-avaliacao-oculta-autora-mobile.png`](qa/m6/08-avaliacao-oculta-autora-mobile.png)                               | «Oculta pelo painel» e motivo visíveis só para a autora.                                   |
| Admin oculta: média desce e comentário sai do público     | **PASS**  | [`10-painel-avaliacoes-admin-desktop.png`](qa/m6/10-painel-avaliacoes-admin-desktop.png)                             | Média 4,5 → 4,0 e lista pública com uma avaliação.                                         |
| Admin repõe: média e comentário voltam                    | **PASS**  | Resultado JSON                                                                                                       | Média 4,0 → 4,5 e comentário novamente público.                                            |
| Developer só consulta                                     | **PASS**  | [`11-painel-avaliacoes-developer-desktop.png`](qa/m6/11-painel-avaliacoes-developer-desktop.png)                     | Sem ocultas, sem nomes completos e sem acções de moderação.                                |
| Isolamento: outra leitora não vê a oculta                 | **PASS**  | [`22-carteira-isolamento-mobile.png`](qa/m6/22-carteira-isolamento-mobile.png), resultado JSON                       | Sem conteúdo nem motivo; a página mostra o estado vazio.                                   |

### 4.2 Cupões e compras

| Cenário                                       | Resultado         | Evidência                                                                                                                                                                      | Observações                                                                                          |
| --------------------------------------------- | ----------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ---------------------------------------------------------------------------------------------------- |
| Admin edita e guarda regras                   | **PASS**          | [`24-painel-regras-admin-desktop.png`](qa/m6/24-painel-regras-admin-desktop.png)                                                                                               | Percentagem de 5 dias alterada 10 → 11 → 10 e persistida após reload.                                |
| Developer consulta regras sem editar          | **PASS**          | [`25-painel-regras-developer-desktop.png`](qa/m6/25-painel-regras-developer-desktop.png)                                                                                       | Campos desactivados, valores visíveis, sem «Guardar regras».                                         |
| Publicação emite cupão e notifica             | **PASS**          | [`21-painel-publicar-lancamento-desktop.png`](qa/m6/21-painel-publicar-lancamento-desktop.png), [`20-carteira-novo-cupao-mobile.png`](qa/m6/20-carteira-novo-cupao-mobile.png) | Regra → emissão → notificação «Novidades» → cupão disponível na carteira.                            |
| Carteira: disponíveis, reservados e histórico | **PASS**          | [`12-carteira-inicial-mobile.png`](qa/m6/12-carteira-inicial-mobile.png), [`13-carteira-inicial-desktop.png`](qa/m6/13-carteira-inicial-desktop.png)                           | Um disponível, dois reservados e três no histórico; estados distintos.                               |
| Cupão aplicado no livro                       | **PASS**          | [`14-livro-cupao-desktop.png`](qa/m6/14-livro-cupao-desktop.png)                                                                                                               | 20%, desconto de 4.000 Kz e total de 16.000 Kz.                                                      |
| Desmarcar o cupão repõe o total               | **PASS**          | [`14-livro-cupao-desmarcado-desktop.png`](qa/m6/14-livro-cupao-desmarcado-desktop.png)                                                                                         | Total volta a 20.000 Kz e o estado passa a «Sem cupão».                                              |
| Compra persiste desconto, preço final e prazo | **PASS**          | [`15-compra-resumo-desktop.png`](qa/m6/15-compra-resumo-desktop.png)                                                                                                           | «Desconto (cupão 20%)», −4.000 Kz, 16.000 Kz e prazo do comprovativo; código do cupão não é exposto. |
| Cupão fica reservado pela compra              | **PASS**          | [`16-carteira-reservado-mobile.png`](qa/m6/16-carteira-reservado-mobile.png)                                                                                                   | O cupão de checkout passa de «Disponível» a «Reservado».                                             |
| Painel da compra sem expor o código           | **PASS**          | [`17-painel-compra-aprovar-desktop.png`](qa/m6/17-painel-compra-aprovar-desktop.png)                                                                                           | Percentagem, 6.000 Kz de desconto, 24.000 Kz final e prazo.                                          |
| Aprovar consome o cupão                       | **PASS**          | [`18-carteira-usado-mobile.png`](qa/m6/18-carteira-usado-mobile.png)                                                                                                           | Cupão passa a «Usado» e fica no histórico.                                                           |
| Cupão usado não volta a ser oferecido         | **PASS**          | [`27-livro-cupao-usado-mobile.png`](qa/m6/27-livro-cupao-usado-mobile.png)                                                                                                     | Sem oferta nem checkbox de cupão na página do livro.                                                 |
| Rejeitar liberta o cupão                      | **PASS**          | [`19-carteira-libertado-mobile.png`](qa/m6/19-carteira-libertado-mobile.png)                                                                                                   | Cupão volta a «Disponível» na carteira.                                                              |
| Cupão expirado não é oferecido                | **PASS**          | [`23-livro-cupao-expirado-mobile.png`](qa/m6/23-livro-cupao-expirado-mobile.png)                                                                                               | Sem oferta e sem código na página pública.                                                           |
| Isolamento de cupões                          | **PASS**          | [`22-carteira-isolamento-mobile.png`](qa/m6/22-carteira-isolamento-mobile.png)                                                                                                 | Outra leitora vê «Ainda não tens cupões.» e nenhum código da principal.                              |
| Cancelar compra liberta o cupão               | **PASS** (testes) | `tests/Feature/Purchases/CouponOnPurchaseTest.php`                                                                                                                             | Exercitado em teste de feature; o browser cobriu a rejeição pelo admin.                              |
| Concorrência de compra/comprovativo           | **PASS** (testes) | `tests/Feature/Purchases/PurchaseConcurrencyTest.php`                                                                                                                          | Uma compra e uma reserva por cupão; um comprovativo vencedor.                                        |
| Expiração automática                          | **PASS** (testes) | `tests/Feature/Purchases/PurchaseExpiryTest.php`                                                                                                                               | O comando cancela a compra expirada e liberta o cupão.                                               |

O critério «o cupão nunca é usado duas vezes» ficou demonstrado em três pontos:
o cupão aprovado passa a `usado`, deixa de aparecer na oferta do livro, e a
compra final mantém o preço correcto (20.000 − 4.000 = 16.000 Kz).

## 5. Privacidade e staff

- A leitora principal só vê as suas avaliações, cupões e compras; `leitor2`
  recebe uma carteira vazia e não vê o conteúdo nem o motivo da avaliação
  oculta.
- A autora vê o motivo da ocultação; as outras leitoras e o público não.
- O `admin` vê nomes completos e pode ocultar/repor e aprovar/rejeitar; o
  `developer` vê apenas avaliações públicas, primeiros nomes e regras em modo
  de leitura, sem acções de escrita.
- O código do cupão não é renderizado no painel de compras nem na página
  privada da compra; só a percentagem e os valores. A página do dono recebe o
  código nas props do Inertia, mas não o mostra.

## 6. Desempenho da landing

Medição com o build de produção, SSR, `scripts/evidence-router.php` e seis
execuções consecutivas do Lighthouse 13.7.0 em mobile. Relatório resumido em
[`qa/m6/lighthouse-resumo.json`](qa/m6/lighthouse-resumo.json).

A primeira série foi feita num Windows partilhado e deu 78 / 3,38 s / 622 ms,
o mesmo artefacto de contenção já descrito na
[#132](https://github.com/NDias17/libraryLaudi/issues/132). Como essa issue foi
fechada após uma série dedicada em Linux (#115) com 99 / 1,54 s / 98 ms, a
medição foi repetida no mesmo tipo de ambiente dedicado, sem outros browsers de
QA a competir por CPU.

| Execução    | Performance | Acessibilidade | LCP simulado | TBT      | CLS       | LCP observado |
| ----------- | ----------- | -------------- | ------------ | -------- | --------- | ------------- |
| 1           | 95          | 100            | 1,78 s       | 227 ms   | 0,002     | 0,46 s        |
| 2           | 95          | 100            | 1,73 s       | 211 ms   | 0,002     | 0,43 s        |
| 3           | 90          | 100            | 0,78 s       | 393 ms   | 0         | 0,48 s        |
| 4           | 94          | 100            | 1,75 s       | 236 ms   | 0         | 0,51 s        |
| 5           | 93          | 100            | 2,04 s       | 230 ms   | 0,002     | 0,48 s        |
| 6           | 94          | 100            | 1,75 s       | 244 ms   | 0         | 0,51 s        |
| **Mediana** | **94**      | **100**        | **1,75 s**   | **233 ms** | **0,001** | **0,48 s**    |

O critério é a mediana de seis execuções, como em
[`docs/m7-performance.md`](m7-performance.md). A execução 3 é o outlier
identificado (performance 90, TBT 393 ms) e não invalida a mediana. O orçamento
da M7 é cumprido: desempenho ≥ 90, acessibilidade ≥ 95, LCP ≤ 2,5 s, TBT ≤ 300
ms e CLS ≤ 0,1.

A série dedicada confirma que o desvio de 78 / 3,38 s / 622 ms era contenção do
ambiente partilhado, não uma regressão da secção de avaliações. Não há novo
defeito a abrir; a #132 já documenta o artefacto e a #115 a referência da M7. A
acessibilidade manteve 100 nas seis execuções.

## 7. Testes e gates

| Gate                                   | Resultado                                                |
| -------------------------------------- | -------------------------------------------------------- |
| PHPUnit completo                       | **523 testes, 519 passaram, 4 skipped, 3.217 asserções** |
| Pint                                   | Passou                                                   |
| PHPStan (nível 6)                      | 0 erros                                                  |
| ESLint                                 | Sem erros                                                |
| Prettier                               | Todos os ficheiros verificados                           |
| TypeScript (`tsc --noEmit`)            | Sem erros                                                |
| Build (`npm run build`, cliente + SSR) | Passou                                                   |

Os testes de feature relevantes para a matriz incluem
`tests/Feature/Reviews/ReviewFlowTest.php`,
`tests/Feature/Coupons/CouponIssuanceTest.php`,
`tests/Feature/Coupons/CouponIssuedNotificationTest.php`,
`tests/Feature/Coupons/CouponWalletTest.php`,
`tests/Feature/Purchases/CouponOnPurchaseTest.php`,
`tests/Feature/Purchases/PurchaseConcurrencyTest.php` e
`tests/Feature/Purchases/PurchaseExpiryTest.php`.

## 8. Limitações e bloqueios

- Não houve capturas em telemóvel físico; a matriz mobile usa Chromium headless
  a 390×844 DPR 2.
- O guião de browser depende de Playwright + Chrome instalados, mas o
  Playwright não está declarado nas dependências do projecto (é instalado com
  `npm install --no-save playwright` na máquina de QA).
- A expiração foi validada com um cupão já expirado e pelos testes do
  agendador; não se esperou pelo `purchases:expire` no browser.
- A concorrência real é coberta pelos testes de feature, não por dois browsers
  em simultâneo.
- O HTML/script sanitizado mantém o texto interior do `<script>` como texto
  escapado; não há execução nem nós perigosos no DOM.
- O servidor embutido do PHP é single-threaded; os tempos do painel e da
  landing não são valores de produção.
- A primeira medição de desempenho num ambiente partilhado ficou abaixo do
  orçamento, como a #132 já documentava; a repetição num ambiente dedicado
  confirmou o orçamento na secção 6.
- O servidor de browser usa `php -S` com `scripts/evidence-router.php`: no
  Linux, o `php artisan serve` não propagou `DB_DATABASE` ao processo filho.
- O guião de browser ignora apenas pedidos `ERR_ABORTED` de prefetch; respostas
  HTTP ≥ 400 em `/build/` e `/storage/` e erros de runtime falham a corrida.

Não foi identificado defeito funcional da M6 nem aberta nova issue de defeito:
o desvio de desempenho era o artefacto de ambiente partilhado já documentado na
[#132](https://github.com/NDias17/libraryLaudi/issues/132), confirmado como não
reproduzido em ambiente dedicado.

## 9. Reprodução

```bash
touch database/qa-m6.sqlite

APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
  php artisan migrate:fresh --force

APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
  APP_URL=http://127.0.0.1:8132 QUEUE_CONNECTION=sync MAIL_MAILER=array \
  php scripts/qa/m6-seed.php

APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
  APP_URL=http://127.0.0.1:8132 QUEUE_CONNECTION=sync MAIL_MAILER=array \
  PURCHASE_PAYMENT_INSTRUCTIONS= PURCHASE_PAYMENT_BANK_NAME= \
  PURCHASE_PAYMENT_ACCOUNT_NAME= PURCHASE_PAYMENT_IBAN= \
  PURCHASE_PAYMENT_PHONE= PURCHASE_SUPPORT_HOURS= \
  PURCHASE_SUPPORT_WHATSAPP= \
  php -S 127.0.0.1:8132 -t public scripts/evidence-router.php

M6_BASE_URL=http://127.0.0.1:8132 node scripts/qa/m6-browser.cjs
```

Para o Lighthouse:

```bash
node bootstrap/ssr/ssr.js

APP_ENV=local APP_URL=http://127.0.0.1:8133 DB_CONNECTION=sqlite \
  DB_DATABASE=database/qa-m6.sqlite \
  php -S 127.0.0.1:8133 -t public scripts/evidence-router.php

for i in 1 2 3 4 5 6; do
  npx --yes lighthouse@13.7.0 http://127.0.0.1:8133/ \
    --only-categories=performance,accessibility \
    --chrome-flags="--headless=new --no-sandbox" --output=json \
    --output-path=storage/app/lighthouse-m6-$i.json --quiet
done

node scripts/qa/m6-lighthouse-summary.cjs
```

## 10. Critérios de aceitação

- [x] A matriz de avaliações e cupões passou no browser, em mobile e desktop.
- [x] O cupão nunca é usado duas vezes e o preço final está correcto.
- [x] As avaliações ocultas ficam excluídas da média, do catálogo e da landing.
- [x] Existem evidência, capturas e limitações em `docs/m6-validation.md` e
      `docs/qa/m6/`.
- [x] O orçamento de desempenho da landing foi revisto e confirmado em ambiente
      dedicado (mediana de 94 / 100 / 1,75 s / 233 ms / 0,001).
- [x] Isolamento de leitoras e leitura/escrita de `admin`/`developer`
      verificados.
