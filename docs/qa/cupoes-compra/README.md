# Cupões na compra — evidência de QA da #139

> Issue: [#139](https://github.com/NDias17/libraryLaudi/issues/139) · Data: 2026-12-10
> Aplicação real, build de produção, SQLite de QA e browser Chromium.

Evidência da aplicação de cupões no checkout, do resumo da compra, da carteira
com os estados `Disponível`/`Reservado`/`Usado`/`Expirado` e do painel de
revisão. Os dados são fictícios e dizem «QA» no título ou na capa; não há
preços, contactos ou copy da Laura inventados.

## Capturas

| Ficheiro                        | Ecrã / estado                                                                            |
| ------------------------------- | ---------------------------------------------------------------------------------------- |
| `01-livro-cupao-desktop.png`    | Página do livro com o cupão de 20% marcado: aviso, `Poupas 4.000 Kz` e `Total 16.000 Kz` |
| `02-livro-cupao-desmarcado.png` | O mesmo livro com o cupão desmarcado: `Sem cupão` e `Total 20.000 Kz`                    |
| `03-compra-resumo-desktop.png`  | Resumo da compra: desconto, total e `Submete o comprovativo até …`                       |
| `04-carteira-desktop.png`       | Carteira a 1280 px: disponível, dois reservados, usado, expirado e «Já tens este Ebook»  |
| `05-carteira-mobile.png`        | A mesma carteira a 390 px, sem scroll horizontal                                         |
| `06-painel-compra-desktop.png`  | Painel: `Cupão aplicado 20%`, `Desconto 4.000 Kz`, `Comprovativo até` e sem o código     |

A compra de QA (`LM-QA-COMPRA-25`, 20%) parte de um Ebook de 20.000 Kz: o
desconto é 4.000 Kz e o total 16.000 Kz. O painel mostra a percentagem e o
desconto mas nunca o código do cupão.

## Resultados

| Verificação                                             | Resultado                                                           |
| ------------------------------------------------------- | ------------------------------------------------------------------- |
| Matriz de browser                                       | **6/6 PASS** — [`resultados-browser.json`](resultados-browser.json) |
| Testes de cupões e expiração da compra                  | **26 testes, 131 asserções**                                        |
| Suite completa                                          | **517 testes, 502 passados, 15 skipped, 3077 asserções**            |
| Pint / PHPStan / ESLint / Prettier / TypeScript / build | Verdes                                                              |

Os testes cobrem, além da UI: reserva na criação, consumo na aprovação,
libertação na rejeição/cancelamento, preço original/desconto/preço final
persistidos, re-submissão bloqueada quando o cupão expirou ou está reservado
por outra compra, compra sem cupão, cupão oculto quando já existe compra
activa/aprovada, cancelamento de compra rejeitada para comprar sem cupão,
isolamento entre leitoras, transições concorrentes com lock da `Purchase` e
visibilidade do cupão no painel.

A expiração automática também está coberta: a criação grava `expires_at`, o
comando `purchases:expire` cancela compras em `AguardaComprovativo` fora do
prazo e liberta o cupão, compras dentro do prazo ficam intactas, linhas antigas
sem `expires_at` usam `created_at + 48h`, e a submissão de comprovativo depois
do prazo é recusada sem gravar ficheiro. A aprovação de uma compra cujo cupão
já não está reservado para ela é bloqueada.

## Correções pedidas na revisão

- **Re-submissão com cupão expirado/reservado**: `Purchase::reserveCoupon()`
  passou a lançar `PurchaseException` específica em vez de retornar em
  silêncio. A transição para `EmValidacao` e a reserva correm na mesma
  transacção, pelo que uma re-submissão inválida não altera a compra nem grava
  o comprovativo (ver `test_resubmitting_after_the_coupon_expires_...`).
- **Concorrência em aprovar/rejeitar/cancelar**: as transições carregam a
  `Purchase` com `lockForUpdate()` e revalidam o estado dentro da transacção.
- **Caminho para «exigir nova compra»**: compras `Rejeitada` podem ser
  canceladas pelo leitor, libertando o cupão e permitindo uma nova compra sem
  ele.
- **Privacidade do cupão**: mensagem única para cupão inexistente/de outra
  conta; o painel distingue cupões libertados com `(libertado)` e nunca
  expõe o código.
- **Compra sem comprovativo**: `purchases.expires_at` é gravado na criação
  (48 h por omissão, configurável em `PURCHASE_PROOF_DEADLINE_HOURS`). O
  scheduler corre `purchases:expire` a cada minuto, cancela a compra e liberta
  o cupão na mesma transacção, como exige a secção 5.5 do design.
- **Aprovação com reserva inválida**: `approve()` aborta com
  `couponReservationMismatch` se a compra tem `coupon_id` mas o cupão não está
  `Reservado` para ela, em vez de aprovar com desconto sem reserva.

## Como foi gerado

```bash
touch database/qa-cupoes-compra.sqlite
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-cupoes-compra.sqlite \
  php artisan migrate:fresh --force
APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-cupoes-compra.sqlite \
  php scripts/qa/coupon-purchase-seed.php

APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-cupoes-compra.sqlite \
  APP_URL=http://127.0.0.1:8128 \
  php artisan serve --host=127.0.0.1 --port=8128

M6_BASE_URL=http://127.0.0.1:8128 node scripts/qa/coupon-purchase-browser.cjs
```

O `coupon-purchase-seed.php` é fail-closed e usa o mesmo `QaDatabaseGuard` da
#138: só escreve em `database/qa*.sqlite`, em `local`/`testing`. As capas são
geradas localmente com GD. A build usada pelo browser é a build de produção
(`npm run build`).

## Limitações

- Capturas mobile em Chromium headless a 390 px, não em telemóvel físico.
- O seed recria as compras e cupões da leitora de QA antes de cada execução,
  para o cenário ser repetível.
- O painel usa a identidade neutra do Filament; a página do livro e a compra
  usam os tokens do leitor.
