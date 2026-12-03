# Validação do M2 — publicação ponta a ponta

Este documento regista a validação da issue #57: criar, carregar, processar, publicar e ler um Ebook no painel e no site público. Complementa o [`docs/m1-validation.md`](m1-validation.md) e o guia de processamento em [`docs/test-guide-processamento-pdf.md`](test-guide-processamento-pdf.md).

A sessão com a Laura ainda não foi possível. A issue admite «a Laura (ou uma conta admin)», por isso o ensaio foi feito com uma conta administradora criada pelo `AdminUserSeeder`, sem acesso directo à base de dados nem a `tinker` durante o percurso. A sessão com a Laura continua a ser útil para validar linguagem e expectativas, mas não bloqueia este ensaio técnico.

## Âmbito

- Login de administrador e criação de um Ebook no painel.
- Upload de capa e PDF, processamento em fila e estado no painel.
- Preço, páginas de degustação e publicação.
- Biblioteca pública, página do livro e amostra no leitor.
- Despublicar e republicar.
- Casos de erro: PDF inválido, capa inválida, processamento falhado, reprocessar e publicar sem páginas.
- Capturas em [`qa/catalogo/`](qa/catalogo/).

## Ambiente

| Item | Valor |
| --- | --- |
| Data | 2026-12-03 |
| Sistema | Windows 11, PHP 8.4.24 |
| Aplicação | Laravel 13.44.1, Inertia/React 19, Filament 5 |
| Base de dados local | SQLite com WAL |
| Navegador | Chrome 158 (headless, 1920×1080 no painel e iPhone 13 emulado no leitor) |
| PDF | qpdf 12.4.2 e Poppler/pdfinfo 26.09.0, portáteis fora do repositório |
| Servidor | ligado a `0.0.0.0:8001` na rede local (no ensaio, `192.168.100.119`) |
| Conta | `admin57@example.com`, criada a partir de `ADMIN_EMAIL`/`ADMIN_PASSWORD` no `.env` local |

Notas de ambiente:

- O PHP nativo do Windows não tinha `intl`, `gd` e `zip` activos. Como o `artisan serve` arranca um processo filho que não herda `-d extension=...`, o servidor foi arrancado com um `php.ini` próprio, fora do repositório. A imagem Docker já inclui estas extensões.
- O fluxo principal correu com a fila `database` e um worker. As capturas dos casos de erro correram com `QUEUE_CONNECTION=sync` por causa de bloqueios do SQLite local quando o worker e o servidor escrevem ao mesmo tempo. Em Docker/MySQL o worker corre em paralelo, como em produção.
- `php artisan storage:link` foi executado; sem ele as capas não são servidas em `/storage`.
- `APP_URL` apontou para o endereço da rede local para que as capas e os links absolutos abrissem no telemóvel.

## Fluxo principal

| Passo | Resultado |
| --- | --- |
| Login em `/painel` | Entra no painel com a conta administradora. |
| Criar Ebook | Título, slug, descrição, preço `14.500 Kz`, 1 página de degustação, capa PNG 1200×1600 e PDF de 3 páginas. O Ebook fica em `Rascunho`, com `page_count = 3`. |
| Processamento | A primeira página ficou gravada 3 s depois da criação (fixture de 3 páginas). O estado passou de `A processar` para `Rascunho`, sem erro. |
| Publicar | Confirmação no painel; o estado passa a `Publicado` e `published_at` fica preenchido. |
| Biblioteca | O livro aparece em `/biblioteca` com capa, preço, páginas e link para a página pública. |
| Página do livro | `/biblioteca/validacao-m2` mostra capa, título, 3 páginas, 1 de degustação, `14.500 Kz`, «Ler degustação» e «Comprar». |
| Leitor | `/leitor/validacao-m2/1` abre a página 1 de 3; o texto da fixture é legível e a navegação responde. |
| Despublicar | Confirmação no painel; o livro desaparece da biblioteca e a página pública responde `404`. |
| Republicar | O livro volta a `Publicado` e a página pública responde `200`. |

Tempos observados no ambiente local:

- PDF válido de 3 páginas: **3 s** entre a criação do Ebook e a primeira página gravada; a falha de um PDF corrompido foi detectada em **1 s**.
- O painel demora mais a reflectir o resultado porque cada verificação recarrega a página; o valor acima vem das datas de criação dos registos, não do tempo de carregamento da UI.

## Casos de erro

| Caso | Resultado | Evidência |
| --- | --- | --- |
| PDF inválido (texto com extensão `.pdf`) | O formulário não grava e mostra «O ficheiro tem de ser um PDF.». | [`painel-erro-pdf-invalido.png`](qa/catalogo/painel-erro-pdf-invalido.png) |
| Capa inválida (`.png` com conteúdo de PDF) | O formulário não grava e mostra «A capa deve ser JPG, PNG ou WebP.». | [`painel-erro-capa-invalida.png`](qa/catalogo/painel-erro-capa-invalida.png) |
| PDF corrompido | O Ebook fica `Falhou`, com `page_count = 0` e a mensagem «O PDF não pôde ser lido. Verifica se está danificado ou protegido e volta a carregá-lo.». O botão «Publicar» fica desactivado com o aviso «É necessário ter páginas processadas e páginas de degustação válidas.». | [`painel-erro-processamento.png`](qa/catalogo/painel-erro-processamento.png), [`painel-publicar-bloqueado.png`](qa/catalogo/painel-publicar-bloqueado.png) |
| Reprocessar o mesmo PDF corrompido | O painel aceita o pedido, mas o processamento volta a falhar. É preciso substituir o PDF. | [`painel-reprocessar.png`](qa/catalogo/painel-reprocessar.png) |
| Recuperar depois da falha | Substituir o PDF por um válido no formulário de edição repõe `Rascunho` e `page_count = 3`; o botão «Publicar» volta a estar activo. | [`painel-recuperado.png`](qa/catalogo/painel-recuperado.png) |
| Publicar sem PDF | O Ebook fica em `Rascunho` com 0 páginas; «Publicar» fica desactivado com o mesmo aviso. | [`painel-publicar-sem-paginas.png`](qa/catalogo/painel-publicar-sem-paginas.png) |
| Livro despublicado | A biblioteca deixa de o listar e `/biblioteca/{slug}` responde `404`. | [`biblioteca-sem-livro-despublicado.png`](qa/catalogo/biblioteca-sem-livro-despublicado.png) |

## Telemóvel

A biblioteca, a página do livro e o leitor foram abertos em emulação de iPhone 13 (390×844, DPR 3, Chrome 158). A amostra mostra a página 1 de 3, o texto da fixture e os controlos de navegação, sem erros de rede.

- [`biblioteca-mobile-validacao.png`](qa/catalogo/biblioteca-mobile-validacao.png)
- [`livro-mobile-validacao.png`](qa/catalogo/livro-mobile-validacao.png)
- [`leitor-amostra-mobile.png`](qa/catalogo/leitor-amostra-mobile.png)

A amostra foi também aberta num telemóvel físico ligado à mesma rede Wi-Fi e abriu a página 1 de 3, com a navegação funcional. Confirmado em 2026-12-03. O IP depende da rede (no ensaio foi `192.168.100.119:8001`); confirma-o com `ipconfig` antes de abrir. A emulação serviu para as capturas; a confirmação em dispositivo físico foi feita à parte.

## Problemas encontrados e correcções

1. **Painel em inglês.** `APP_LOCALE=pt_PT` não tem traduções no Filament (existem `pt` e `pt_BR`), por isso «Criar», «Cancelar» e «Terminar Sessão» apareciam como «Create», «Cancel» e «Sign out». Passou a `APP_LOCALE=pt`, que é português europeu («Eliminar», «Guardar»). A alteração está no `.env.example`.
2. **Erro técnico exposto no painel.** A falha do qpdf era concatenada à mensagem e mostrava avisos em inglês e caminhos temporários do servidor. O `PdfProcessor` passou a lançar só a mensagem accionável em português e a enviar o detalhe para o log. O teste do job verifica a mensagem.
3. **Ambiente local, não defeito de produto.** Faltavam `qpdf`/`pdfinfo` e as extensões `intl`/`gd`/`zip` no PHP nativo; o worker e o servidor a escrever no mesmo SQLite provocaram bloqueios. Ficou documentado acima. Para trabalho diário, o caminho recomendado continua a ser Docker/MySQL, como no `README.md`.

Observações para a sessão com a Laura:

- A tabela de Ebooks é larga: a 1440 px a coluna de acções obriga a deslocação horizontal; a 1920 px cabe com uma pequena deslocação. Vale a pena confirmar no portátil dela.
- O formulário permite guardar um rascunho sem capa ou sem PDF; a publicação fica bloqueada. É intencional, mas convém confirmar que é o comportamento esperado.
- A mensagem de falha identifica a causa e pede para voltar a carregar o PDF, mas não tem um atalho directo para o campo; a recuperação faz-se em «Editar».

## Limitações

- A sessão com a Laura ainda não foi possível; o ensaio usou uma conta administradora, como a issue permite. A validação de linguagem e de expectativas com a Laura fica pendente.
- Não foi usado um PDF real da Laura (o ficheiro de 37 MB não está no repositório); o ensaio usou a fixture sintética de 3 páginas. O desempenho com livros reais continua por medir.
- As capturas móveis foram feitas em emulação; a abertura em telemóvel físico foi confirmada à parte, em 2026-12-03.
- O ambiente local é SQLite e PHP nativo; o Docker usa MySQL. Os tempos e a concorrência não são directamente comparáveis com produção.
- Compras, cupões e emails são M3 e ficam fora desta validação.

## Critérios de aceitação da #57

- [x] Uma conta admin cria, processa e publica um livro sem usar `tinker` nem a base de dados durante o percurso.
- [x] O livro aparece na biblioteca e na página pública.
- [x] A amostra abre no leitor em telemóvel físico (confirmado em 2026-12-03) e em emulação para as capturas.
- [x] Os casos de erro têm mensagens claras e recuperação.
- [x] Existem capturas em [`qa/catalogo/`](qa/catalogo/) e este registo.
- [x] Os bloqueios encontrados foram corrigidos (idioma e mensagem de erro) ou documentados (ambiente local).
- [ ] Seguimento recomendado (não bloqueia): sessão com a Laura para validar linguagem e expectativas.

## Capturas

Painel:

- [`painel-lista-ebooks.png`](qa/catalogo/painel-lista-ebooks.png)
- [`painel-criar-ebook.png`](qa/catalogo/painel-criar-ebook.png)
- [`painel-ebook-processado.png`](qa/catalogo/painel-ebook-processado.png)
- [`painel-confirmar-publicacao.png`](qa/catalogo/painel-confirmar-publicacao.png)
- [`painel-publicado.png`](qa/catalogo/painel-publicado.png)
- [`painel-confirmar-despublicacao.png`](qa/catalogo/painel-confirmar-despublicacao.png)

Erros:

- [`painel-erro-pdf-invalido.png`](qa/catalogo/painel-erro-pdf-invalido.png)
- [`painel-erro-capa-invalida.png`](qa/catalogo/painel-erro-capa-invalida.png)
- [`painel-erro-processamento.png`](qa/catalogo/painel-erro-processamento.png)
- [`painel-publicar-bloqueado.png`](qa/catalogo/painel-publicar-bloqueado.png)
- [`painel-publicar-sem-paginas.png`](qa/catalogo/painel-publicar-sem-paginas.png)
- [`painel-reprocessar.png`](qa/catalogo/painel-reprocessar.png)
- [`painel-recuperado.png`](qa/catalogo/painel-recuperado.png)

Site público e leitor:

- [`biblioteca-validacao.png`](qa/catalogo/biblioteca-validacao.png)
- [`biblioteca-mobile-validacao.png`](qa/catalogo/biblioteca-mobile-validacao.png)
- [`livro-validacao.png`](qa/catalogo/livro-validacao.png)
- [`livro-mobile-validacao.png`](qa/catalogo/livro-mobile-validacao.png)
- [`leitor-amostra-mobile.png`](qa/catalogo/leitor-amostra-mobile.png)
- [`biblioteca-sem-livro-despublicado.png`](qa/catalogo/biblioteca-sem-livro-despublicado.png)
