# Validação do M3 — compra manual ponta a ponta

Este documento regista a validação da issue #63: uma compra manual completa, desde a criação da conta até à leitura do livro depois da aprovação, incluindo a rejeição e a re-submissão. Complementa o [`docs/m2-validation.md`](m2-validation.md) e o [`docs/m1-validation.md`](m1-validation.md).

## Âmbito

- Registo de leitor e compra de um Ebook publicado.
- Código de referência, instruções de pagamento e submissão do comprovativo.
- Aprovação e rejeição no painel, com motivo e re-submissão.
- Acesso ao livro completo só depois da aprovação.
- Emails do ciclo de compra e destinatários.
- Casos de erro: comprovativo inválido, compra duplicada, Ebook não publicado, acesso antes/depois da aprovação e compra de outro leitor.
- Capturas em [`qa/compras/`](qa/compras/).

## Ambiente

| Item | Valor |
| --- | --- |
| Data | 2026-12-04 |
| Sistema | Windows 11, PHP 8.4.24 |
| Aplicação | Laravel 13, Inertia/React 19, Filament 5 |
| Base de dados local | SQLite com WAL |
| Navegador | Chrome 158; iPhone 13 emulado (390×844, DPR 3) para as capturas do leitor; 1440×1000 no painel; confirmação final em telemóvel físico |
| Servidor | `http://localhost:8001`, ligado a `0.0.0.0` na rede local |
| Contas | Admin `admin57@example.com`; leitores `leitor63@example.com` e `leitor63-b@example.com`, criados em `/register` |
| Email | Receptor SMTP local em `127.0.0.1:2525`; mensagens guardadas em `.eml` |
| Dados | `validacao-m2` (3 páginas, 14.500 Kz, 1 de degustação) e `rejeicao-63` (2 páginas, 9.000 Kz, 1 de degustação) |

Notas de ambiente:

- Os dados de pagamento do `.env` local foram substituídos por valores fictícios para as capturas (`+244 900 000 000` e IBAN terminado em zeros). O repositório não contém dados bancários; o `.env` não é versionado.
- `MAIL_MAILER=smtp` apontou para o receptor local. Não houve entrega numa caixa real, nem SPF/DKIM; o remetente foi `hello@example.com`. O objectivo foi validar destinatários e conteúdo.
- `QUEUE_CONNECTION=sync` no ensaio local. As notificações implementam `ShouldQueue` e são cobertas pelos testes; em Docker/produção correm na fila.
- O ambiente nativo precisou de `APP_URL` na porta 8001, `APP_LOCALE=pt` e dos binários de PDF configurados. Estes ajustes são locais; o `.env.example` continua a ser a referência.

## Fluxo principal

| Passo | Resultado |
| --- | --- |
| Registo da leitora A | Conta criada em `/register`; email de verificação recebido. |
| Compra em `/biblioteca/validacao-m2` | «Comprar» criou a compra **LM-WFQAVODK** em 3,8 s e abriu o checkout. |
| Compra duplicada | Com duas abas abertas antes da compra, a segunda submissão foi redireccionada para a mesma compra; não houve duplicado. |
| Acesso antes da aprovação | A página 1 abriu como degustação; a página 2 mostrou «Acesso não autorizado». |
| Comprovativo inválido | Um ficheiro de texto com extensão `.pdf` foi rejeitado com «O comprovativo tem de ser PDF, JPG ou PNG.». |
| Comprovativo válido | PDF submetido; a compra passou a **Em validação**; o comprovativo ficou no disco privado. |
| Aprovação | O admin aprovou no painel; a compra passou a **Aprovada** e a leitora recebeu o email. |
| Leitura completa | «Ler Ebook» apareceu e a página 2 abriu para a leitora. |
| Segunda compra | **LM-MNLRNLBH** (`rejeicao-63`) submetida e colocada em validação. |
| Rejeição | O admin rejeitou com o motivo «O comprovativo está ilegível. Envia uma imagem nítida do talão.»; a leitora viu o motivo. |
| Re-submissão | A leitora submeteu outro PDF; a compra voltou a **Em validação**; o admin aprovou; a página 2 de `rejeicao-63` abriu. |
| Despublicar | A página pública passou a `404`; o `POST` de compra também devolveu `404`; o livro foi republicado no fim. |

Tempos observados:

- Compra → checkout: **3,8 s** e **4,2 s**, incluindo navegação e captura.
- Registo → primeira compra: cerca de **13 s** (10:09:02 → 10:09:15).
- Compra 14: criada às 10:09:15, comprovativo às 10:09:43, aprovada às 10:10:24.
- Compra 15: criada às 10:10:47, primeiro comprovativo às 10:10:52, re-submissão às 10:11:16, aprovada às 10:11:29.
- Ensaio completo, com dois registos, capturas e esperas: **190,2 s**.

## Telemóvel

A compra aprovada em `/compras/14` e a página 2 de `/leitor/validacao-m2/2` foram abertas num telemóvel físico ligado à mesma rede Wi-Fi, em 2026-12-04. O checkout e a leitura apareceram corretamente, sem erros de rede. As capturas móveis continuam a ser de emulação de iPhone 13.

## Emails

| Email | Destinatário | Assunto |
| --- | --- | --- |
| Verificação da conta A | `leitor63@example.com` | «Verify your email address» (inglês — #83) |
| Compra criada (14) | `leitor63@example.com` | «A tua compra foi criada — LM-WFQAVODK» |
| Comprovativo (14) | `admin57@example.com` | «Comprovativo submetido — LM-WFQAVODK» |
| Verificação da conta B | `leitor63-b@example.com` | «Verify your email address» (inglês — #83) |
| Compra aprovada (14) | `leitor63@example.com` | «Compra aprovada — LM-WFQAVODK» |
| Compra criada (15) | `leitor63@example.com` | «A tua compra foi criada — LM-MNLRNLBH» |
| Comprovativo (15) | `admin57@example.com` | «Comprovativo submetido — LM-MNLRNLBH» |
| Compra rejeitada (15) | `leitor63@example.com` | «Compra rejeitada — LM-MNLRNLBH» (com o motivo) |
| Re-submissão (15) | `admin57@example.com` | «Comprovativo submetido — LM-MNLRNLBH» |
| Compra aprovada (15) | `leitor63@example.com` | «Compra aprovada — LM-MNLRNLBH» |

- Todos os emails do ciclo chegaram ao destinatário certo: leitora para criação/decisão e admin para o comprovativo.
- O outro leitor (`leitor63-b`) não recebeu nenhum email de compra.
- O rodapé dos emails diz «© 2026 Laudi Maison. All rights reserved.», em inglês; ficou registado na #83.
- Evidência: [`email-compra-aprovada.png`](qa/compras/email-compra-aprovada.png) e [`email-comprovativo-admin.png`](qa/compras/email-comprovativo-admin.png).

## Acesso

| Cenário | Resultado |
| --- | --- |
| Página 2 antes da aprovação | «Acesso não autorizado» no leitor (a página 1 é degustação). |
| Página 2 depois da aprovação | Abre normalmente. |
| Compra de outro leitor | `403`; a página é a resposta padrão do Laravel, em inglês (#84). |
| Comprovativo de outro leitor | `403`. |
| Comprovativo no admin | `200`; o link «Abrir comprovativo» funciona no painel. |
| Ebook despublicado | Página pública `404`; `POST /compras/{slug}` também `404`. |

O comprovativo mais recente é o mostrado depois da re-submissão (foi verificado o link para o segundo ficheiro).

## Problemas encontrados

1. **Emails com textos em inglês (#83).** O email de verificação chega como «Verify your email address» e o rodapé de todos os emails diz «All rights reserved.». O email de verificação também é enviado de forma síncrona, atrasando o registo. Os emails do ciclo de compra estão em português.
2. **Página 403 crua (#84).** Um leitor que abre a compra ou o comprovativo de outro recebe `403`, mas vê a página padrão do Laravel em inglês. O bloqueio de segurança está correto; falta a página com marca e em português.
3. Observações menores: no modal de rejeição, o botão de confirmação chama-se «Submeter»; o IBAN parte em várias linhas a 390 px; as instruções de pagamento continuam visíveis depois da decisão; o remetente dos emails é `hello@example.com` no ambiente local.

## Limitações

- O email foi entregue num receptor SMTP local, não numa caixa real; não foram testados SPF, DKIM ou entregabilidade.
- A fila local correu em `sync`; o caminho `ShouldQueue` está coberto por testes, mas não foi exercitado com um worker neste ensaio.
- As capturas do leitor foram feitas em emulação de iPhone 13; a compra e a leitura foram confirmadas num telemóvel físico em 2026-12-04. O servidor ficou acessível em `http://localhost:8001` na máquina e na rede local (o IP varia com a rede).
- O comprovativo usado é a fixture PDF sintética, não um talão bancário real.
- O ambiente local é SQLite/PHP nativo; Docker/MySQL difere na concorrência e nos tempos.
- Cupões, notas e pagamentos automáticos ficam fora do âmbito.

## Critérios de aceitação da #63

- [x] Uma compra completa é feita e aprovada sem intervenção de developer no fluxo (o admin usa o painel).
- [x] O acesso ao livro completo só é libertado depois da aprovação.
- [x] A rejeição mostra o motivo e permite re-submeter.
- [x] Os emails essenciais chegam aos destinatários certos (com os textos em inglês registados na #83).
- [x] Um leitor não acede a compras nem comprovativos de outro (bloqueio correto; apresentação na #84).
- [x] Existem capturas e este registo.
- [x] Os bloqueios encontrados foram registados em issues (#83 e #84); não foi encontrado um bloqueio funcional no fluxo.
- [x] Confirmação num telemóvel físico em 2026-12-04.

## Seguimento

- Confirmação em telemóvel físico feita em 2026-12-04: a compra aprovada e a página 2 do livro abriram sem erros de rede.

## Capturas

Checkout e leitor:

- [`checkout-aguarda-comprovativo.png`](qa/compras/checkout-aguarda-comprovativo.png)
- [`checkout-erro-comprovativo.png`](qa/compras/checkout-erro-comprovativo.png)
- [`checkout-em-validacao.png`](qa/compras/checkout-em-validacao.png)
- [`checkout-rejeitada.png`](qa/compras/checkout-rejeitada.png)
- [`checkout-aprovada.png`](qa/compras/checkout-aprovada.png)
- [`acesso-antes-aprovacao.png`](qa/compras/acesso-antes-aprovacao.png)
- [`acesso-compra-alheia-403.png`](qa/compras/acesso-compra-alheia-403.png)
- [`leitor-completo-aprovado.png`](qa/compras/leitor-completo-aprovado.png)
- [`leitor-rejeicao-aprovado.png`](qa/compras/leitor-rejeicao-aprovado.png)

Painel:

- [`painel-compra-em-validacao.png`](qa/compras/painel-compra-em-validacao.png)
- [`painel-compra-aprovada.png`](qa/compras/painel-compra-aprovada.png)
- [`painel-compra-rejeitada.png`](qa/compras/painel-compra-rejeitada.png)

Ebook despublicado:

- [`livro-nao-publicado-404.png`](qa/compras/livro-nao-publicado-404.png)

Emails:

- [`email-compra-aprovada.png`](qa/compras/email-compra-aprovada.png)
- [`email-comprovativo-admin.png`](qa/compras/email-comprovativo-admin.png)
