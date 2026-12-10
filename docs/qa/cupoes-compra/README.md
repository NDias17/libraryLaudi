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
| `03-compra-resumo-desktop.png`  | Resumo da compra: `Desconto (cupão 20%) −4.000 Kz` e `Total a liquidar 16.000 Kz`        |
| `04-carteira-desktop.png`       | Carteira a 1280 px: disponível, dois reservados, usado, expirado e «Já tens este Ebook»  |
| `05-carteira-mobile.png`        | A mesma carteira a 390 px, sem scroll horizontal                                         |
| `06-painel-compra-desktop.png`  | Painel: `Cupão aplicado 20%`, `Desconto 4.000 Kz` e sem o código do cupão                |

A compra de QA (`LM-QA-COMPRA-25`, 20%) parte de um Ebook de 20.000 Kz: o
desconto é 4.000 Kz e o total 16.000 Kz. O painel mostra a percentagem e o
desconto mas nunca o código do cupão.

## Resultados

| Verificação                                             | Resultado                                                           |
| ------------------------------------------------------- | ------------------------------------------------------------------- |
| Matriz de browser                                       | **6/6 PASS** — [`resultados-browser.json`](resultados-browser.json) |
| Testes de cupões na compra                              | **20 testes, 105 asserções**                                        |
| Suite completa                                          | **511 testes, 496 passados, 15 skipped, 3051 asserções**            |
| Pint / PHPStan / ESLint / Prettier / TypeScript / build | Verdes                                                              |

Os testes cobrem, além da UI: reserva na criação, consumo na aprovação,
libertação na rejeição/cancelamento, preço original/desconto/preço final
persistidos, re-submissão bloqueada quando o cupão expirou ou está reservado
por outra compra, compra sem cupão, cupão oculto quando já existe compra
activa/aprovada, cancelamento de compra rejeitada para comprar sem cupão,
isolamento entre leitoras, transições concorrentes com lock da `Purchase` e
visibilidade do cupão no painel.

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
