# QA da M6 — avaliações e cupões

Evidência de browser da issue
[#140](https://github.com/NDias17/libraryLaudi/issues/140), produzida com a
aplicação real sobre uma base SQLite de QA.

- Cenário determinístico: [`cenario.json`](cenario.json)
- Resultado das 35 verificações e 28 capturas: [`resultados-browser.json`](resultados-browser.json)
- Resumo das seis execuções do Lighthouse: [`lighthouse-resumo.json`](lighthouse-resumo.json)
- Documento de milestone: [`../../m6-validation.md`](../../m6-validation.md)

## Contas

| Papel                     | Conta                  | Uso                                     |
| ------------------------- | ---------------------- | --------------------------------------- |
| Leitora principal         | `leitor@laudi.test`    | Avaliações, cupões, compras e carteira  |
| Outra leitora             | `leitor2@laudi.test`   | Isolamento de avaliações e cupões       |
| Leitora sem elegibilidade | `leitor3@laudi.test`   | Avaliação sem compra nem progresso      |
| Admin                     | `admin@laudi.test`     | Moderação, compras, regras e publicação |
| Developer                 | `developer@laudi.test` | Consulta sem edição nem dados ocultos   |

Palavra-passe de todas as contas: `qa-password`.

## Ebooks do cenário

| Chave         | Slug               | Estado inicial                                       |
| ------------- | ------------------ | ---------------------------------------------------- |
| `reviews`     | `qa-m6-rituais`    | Duas avaliações visíveis (5 e 4 estrelas), média 4,5 |
| `hidden_only` | `qa-m6-vozes`      | Uma avaliação oculta da leitora principal            |
| `checkout`    | `qa-m6-checkout`   | Cupão disponível de 20%                              |
| `approve`     | `qa-m6-aprovar`    | Compra em validação com cupão reservado              |
| `reject`      | `qa-m6-rejeitar`   | Compra em validação com cupão reservado              |
| `expired`     | `qa-m6-expirado`   | Cupão expirado                                       |
| `used`        | `qa-m6-usado`      | Compra aprovada e cupão consumido                    |
| `owned`       | `qa-m6-possuido`   | Ebook já comprado; cupão no histórico                |
| `launch`      | `qa-m6-lancamento` | Rascunho com páginas, publicado pelo admin           |

As três regras activas usam as medalhas de 5, 10 e 20 dias (10%, 15% e 20%).
A leitora principal tem a medalha de 20 dias.

## Capturas

| Ficheiro                                                            | Conteúdo                                         |
| ------------------------------------------------------------------- | ------------------------------------------------ |
| `01-landing-mobile.png`, `02-landing-desktop.png`                   | Testemunhos, média 4,5 e estado vazio na landing |
| `03-catalogo-mobile.png`, `04-catalogo-desktop.png`                 | Médias e contagem no catálogo                    |
| `05-livro-avaliacoes-mobile.png`                                    | Avaliações visíveis, selo de compra e média      |
| `06-livro-sem-avaliacoes-mobile.png`                                | Estado vazio editorial                           |
| `07-formulario-avaliacao-mobile.png`                                | Formulário de edição de avaliação                |
| `08-avaliacao-oculta-autora-mobile.png`                             | Motivo da ocultação visível só para a autora     |
| `09-inelegivel-mobile.png`                                          | Leitora sem compra/progresso                     |
| `10-painel-avaliacoes-admin-desktop.png`                            | Admin com nomes completos e acções               |
| `11-painel-avaliacoes-developer-desktop.png`                        | Developer sem ocultas, nomes completos ou acções |
| `12-carteira-inicial-mobile.png`, `13-carteira-inicial-desktop.png` | Carteira com disponíveis, reservados e histórico |
| `14-livro-cupao-desktop.png`                                        | Cupão aplicado no livro                          |
| `14-livro-cupao-desmarcado-desktop.png`                             | Cupão desmarcado, total sem desconto             |
| `15-compra-resumo-desktop.png`                                      | Desconto, preço final e prazo                    |
| `16-carteira-reservado-mobile.png`                                  | Cupão reservado pela compra                      |
| `17-painel-compra-aprovar-desktop.png`                              | Compra no painel sem expor o código              |
| `18-carteira-usado-mobile.png`                                      | Cupão consumido após aprovação                   |
| `19-carteira-libertado-mobile.png`                                  | Cupão devolvido após rejeição                    |
| `20-carteira-novo-cupao-mobile.png`                                 | Cupão emitido na publicação e notificação        |
| `21-painel-publicar-lancamento-desktop.png`                         | Publicação do rascunho                           |
| `22-carteira-isolamento-mobile.png`                                 | Carteira vazia de outra leitora                  |
| `23-livro-cupao-expirado-mobile.png`                                | Cupão expirado não oferecido                     |
| `24-painel-regras-admin-desktop.png`                                | Regras editáveis e guardadas                     |
| `25-painel-regras-developer-desktop.png`                            | Regras em leitura, campos desactivados           |
| `26-xss-comentario-mobile.png`                                      | Comentário com HTML/script tratado como texto    |
| `27-livro-cupao-usado-mobile.png`                                   | Cupão usado não oferecido outra vez              |

## Reprodução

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

O guião de browser usa Playwright com o Chrome instalado no sistema
(`channel: 'chrome'`). O Playwright não está nas dependências do projecto; numa
máquina de QA é necessário `npm install --no-save playwright`.

## Limitações

- O viewport móvel é emulado em Chromium headless a 390×844 DPR 2; não houve
  capturas em telemóvel físico nesta validação.
- O seed usa GD para gerar capas locais e caminhos de fonte Windows com
  alternativas Linux.
- As variáveis `PURCHASE_PAYMENT_*` e `PURCHASE_SUPPORT_*` ficam vazias no
  cenário, para não inventar contactos ou dados bancários da Laura.
- A expiração de compras é validada sobretudo pelos testes de feature; no
  browser foi usado um cupão já expirado, sem esperar pelo agendador.
- A concorrência de compras e de comprovativos é validada em
  `tests/Feature/Purchases/PurchaseConcurrencyTest.php`; o browser cobre o
  fluxo sequencial.
- O servidor embutido do PHP é single-threaded; os tempos locais não
  representam produção.
- O guião falha com erros de runtime e respostas HTTP ≥ 400 em `/build/` e
  `/storage/`; apenas ignora pedidos `ERR_ABORTED` de prefetch.
- A série de desempenho em ambiente dedicado (mediana de 94 / 100 / 1,75 s /
  233 ms) está na secção 6 de [`../../m6-validation.md`](../../m6-validation.md).
