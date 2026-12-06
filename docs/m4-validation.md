# Validação da M4 — notas, progresso e favoritos

> Issue: [#82](https://github.com/NDias17/libraryLaudi/issues/82) · Marco: M4 · Data: 2026-12-06
> Base de código: `dev` em `b84a543` (UX de selecção directa do #96). A validação física principal foi feita em `ff2b4f0`, antes do #96; o novo fluxo de selecção/editor aguarda reteste no Redmi 14C.

## 1. Objectivo

Registar a validação ponta a ponta da M4 e provar que notas, progresso e favoritos são privados e funcionam no leitor móvel.

## 2. Ambiente

| Item | Valor |
| --- | --- |
| Servidor | `http://192.168.0.187:8001` |
| Rede | Wi-Fi local `NDias_Home` |
| Base | `dev` em `b84a543` (fluxo #96); validação física principal em `ff2b4f0` |
| Telemóvel | Redmi 14C (2409BRN2CA), 4 GB de RAM |
| Sistema | Android 16 |
| Browser | Chrome 158.0.8127.92 |
| Conta principal | `leitor@laudi.test` — compra aprovada de `demo-m2` |
| Conta sem compra | `leitor2@laudi.test` |
| Staff | `admin@laudi.test`, `developer@laudi.test` |

Os Ebooks de teste são `demo-m2` (3 páginas, uma rodada a 90°) e `demo-sem-texto` (uma página de imagem sem camada de texto). Os dados de teste são fictícios.

## 3. Matriz de validação

| Cenário | Resultado | Evidência | Observações |
| --- | --- | --- | --- |
| Selecção de texto, barra, editor e nota de selecção | **PASS no fluxo anterior; reteste pendente no #96** | [`qa/notas-selecao/08-selecao-direta-mobile.png`](qa/notas-selecao/08-selecao-direta-mobile.png), [`qa/notas-selecao/09-editor-flutuante-mobile.png`](qa/notas-selecao/09-editor-flutuante-mobile.png), [`qa/notas/06-editor-fluxo-anterior-redmi-14c.jpeg`](qa/notas/06-editor-fluxo-anterior-redmi-14c.jpeg) | O fluxo anterior passou no Redmi 14C; a experiência #96 (selecção directa, sem «Anotar», diálogo flutuante) tem de ser repetida no telemóvel, sobretudo a abertura do teclado. |
| Marcador após rotação | **PASS** | [`qa/notas/03-marcador-paisagem-redmi-14c.jpeg`](qa/notas/03-marcador-paisagem-redmi-14c.jpeg), [`qa/notas/04-marcador-retrato-redmi-14c.jpeg`](qa/notas/04-marcador-retrato-redmi-14c.jpeg) | O marcador manteve-se ancorado ao texto nas duas orientações. |
| Marcador após zoom e recarregamento | **PASS** | [`qa/notas-selecao/06-nota-recarregada-mobile.png`](qa/notas-selecao/06-nota-recarregada-mobile.png) | Confirmado no dispositivo; a captura da reposição após recarregar está na evidência de apoio. |
| Swipe, pinça, duplo toque e pan no modo Notas | **PASS** | Confirmação manual no Redmi 14C | Sem vídeo dedicado; os gestos não navegaram nem alteraram o zoom enquanto o modo estava activo. |
| Nota de página, lista, filtros por livro/cor e estados vazios | **PASS** | [`qa/notas-pagina/`](qa/notas-pagina/README.md) | Lista agrupada, filtros combinados, estado vazio e estado de filtro sem resultados. |
| Editar/apagar nota pela lista e pelo leitor | **PASS** | [`qa/notas-pagina/09-lista-editar-nota-mobile.png`](qa/notas-pagina/09-lista-editar-nota-mobile.png), [`qa/notas-pagina/10-lista-apagar-nota-mobile.png`](qa/notas-pagina/10-lista-apagar-nota-mobile.png) | Diálogo de edição e confirmação de remoção. |
| Progresso, «Continuar a ler», conclusão e «Reler» | **PASS** | [`qa/progresso/`](qa/progresso/README.md), [`qa/notas/05-livro-continuar-redmi-14c.jpeg`](qa/notas/05-livro-continuar-redmi-14c.jpeg) | O livro mostrou `33% · p. 1 de 3` e «Continuar a ler». |
| Favoritos, toggle, lista e estado vazio | **PASS** | [`qa/notas/07-biblioteca-favorito-mobile.png`](qa/notas/07-biblioteca-favorito-mobile.png), [`qa/notas/08-biblioteca-favoritos-vazio-mobile.png`](qa/notas/08-biblioteca-favoritos-vazio-mobile.png), `FavoriteFlowTest` | Biblioteca com 1 favorito e estado vazio; toggle/isolamento cobertos pelos testes. |
| Outro leitor não vê/altera notas, progresso ou favoritos | **PASS** | [`qa/notas-selecao/07-outro-leitor-sem-notas-mobile.png`](qa/notas-selecao/07-outro-leitor-sem-notas-mobile.png), testes de política | `leitor2` não recebeu marcadores; policies e testes cobrem notas, favoritos e progresso. |
| `admin`/`developer` sem rota para notas | **PASS** | [`qa/notas/01-painel-developer-sem-notas-redmi-14c.jpeg`](qa/notas/01-painel-developer-sem-notas-redmi-14c.jpeg), [`qa/notas/02-painel-admin-sem-notas-redmi-14c.jpeg`](qa/notas/02-painel-admin-sem-notas-redmi-14c.jpeg) | Painéis sem recurso de notas; `NotePolicy` recusa o acesso. |
| Erros: sessão sem compra, PDF sem camada de texto, selecção cancelada, nota apagada | **PASS** | `tests/Feature/Reader/NoteTest.php`, `NotePageTest.php`, `ReadingProgressTest.php`, `EbookPageTest.php` | Comportamento coberto por testes; a nota de página tem caminho alternativo no `demo-sem-texto`. |
| Capturas para o registo final | **PASS** | [`qa/notas/`](qa/notas/README.md), [`qa/notas-pagina/`](qa/notas-pagina/README.md), [`qa/notas-selecao/`](qa/notas-selecao/README.md), [`qa/progresso/`](qa/progresso/README.md) | Capturas físicas no Redmi 14C e capturas da aplicação em viewport móvel/desktop. |

## 4. Defeito encontrado e corrigido

Durante a validação no Redmi 14C, a barra nativa de selecção do Android ficou por cima da barra da nota, escondendo as cores e «Escrever nota». O estado anterior está em [`qa/notas/defeitos/01-barra-nativa-sobreposta-antes-correcao.jpeg`](qa/notas/defeitos/01-barra-nativa-sobreposta-antes-correcao.jpeg).

A correcção em `resources/css/reader-notes.css` fixa a barra da nota acima do rodapé em ecrãs móveis. O fluxo foi repetido no dispositivo e passou; o editor e os marcadores foram usados depois da correcção.

## 5. Testes automatizados

- `php artisan test tests/Feature/Reader`
- `php artisan test tests/Feature/Notes`
- `php artisan test tests/Feature/Favorites`
- `php artisan test tests/Feature/ReadingDataModelTest.php tests/Feature/ReadingDataPolicyTest.php`
- `vendor/bin/pint --test`
- `vendor/bin/phpstan analyse --memory-limit=1G --no-progress`
- `npm run lint`
- `npm run format:check`
- `npm run typecheck`
- `npm run build`

O CI do PR final tem de repetir estes gates em Ubuntu/MySQL.

## 6. Limitações e seguimento

- As capturas do Redmi 14C foram comprimidas pelo WhatsApp.
- A validação física foi feita em `ff2b4f0`; o #97 foi fechado por decisão de produto e o `dev` mantém a UX do #96. Falta repetir no Redmi 14C a selecção directa, o diálogo flutuante e a abertura do teclado.
- Cenários sem captura dedicada: zoom do marcador, recarregamento, gestos e toggle de favoritos. Foram confirmados manualmente e/ou por testes automatizados.
- A suite completa local no Windows continua limitada por `intl`/`GD`; o CI usa Ubuntu e as extensões necessárias.

## 7. Critérios de aceitação

- [ ] O fluxo de selecção/nota/marcador/lista funciona no telemóvel com a UX #96.
- [x] Progresso/retoma e favoritos funcionam.
- [x] Outro leitor não acede a notas, progresso ou favoritos.
- [x] Admin/developer não têm rota para notas.
- [x] Existem capturas e registo em `docs/m4-validation.md` e `docs/qa/notas/`.
- [x] Bloqueios corrigidos ou registados.

## 8. Reprodução

1. Servir a aplicação com `php artisan serve --host=0.0.0.0 --port=8001`.
2. Autenticar com `leitor@laudi.test` e abrir `demo-m2`.
3. Seleccionar texto, criar nota, rodar o dispositivo, recarregar e confirmar o marcador.
4. Abrir «As minhas notas», filtrar por livro/cor, editar e apagar.
5. Abrir «A minha biblioteca», testar «Continuar a ler» e o coração de favorito.
6. Repetir a leitura de notas com `leitor2@laudi.test` e confirmar que não vê as do primeiro leitor.
7. Autenticar como `admin`/`developer` e confirmar que não existe entrada nem rota de notas.
