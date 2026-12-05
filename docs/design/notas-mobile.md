# Notas, progresso e favoritos — especificação de design

> Issue: [#76](https://github.com/NDias17/libraryLaudi/issues/76) · Marco: M4 · Estado: pronto para revisão
> Extensão de [`leitor-mobile.md`](leitor-mobile.md). Tokens em [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md).
> Fonte visual: composições HTML em [`notas-mobile/src/screens.html`](notas-mobile/src/screens.html) e exportações em [`notas-mobile/`](notas-mobile/).
> Exploração inicial no Stitch: «M4 — Notas, progresso e favoritos» (ID `7974170733032053510`). A fonte versionada é o HTML e os PNGs.

## 1. Objectivo

Definir a experiência mobile de notas, marcadores, progresso, retoma da leitura e favoritos antes da implementação da M4. O leitor e o acesso às páginas compradas já existem; esta camada acrescenta a escrita e a consulta de dados privados sem alterar a leitura em si.

O documento fecha as decisões de interacção que a M1 deixou em aberto, sobretudo a convivência entre selecção de texto, swipe, pinça, duplo toque e pan. A implementação, o backend e as notas de outros leitores ficam fora do âmbito.

## 2. Princípios

1. **A leitura continua a ser o produto.** A camada de notas é discreta, entra por vontade explícita e sai sem deixar rasto visual.
2. **Privacidade por desenho.** Uma nota só existe para o leitor que a escreveu. Nenhum ecrã, lista, contador ou endpoint do painel a expõe a outra pessoa.
3. **Quatro cores, uma identidade.** As notas usam apenas marfim, areia, cacau e escuro, com opacidades derivadas. Não entram vermelhos, verdes, rosas ou branco puro.
4. **Posição relativa, não pixels.** A nota guarda coordenadas normalizadas à página para sobreviver a zoom, rotação e tamanhos de ecrã diferentes.
5. **Sem gestos invisíveis.** A selecção suspende os gestos que colidem e devolve-os ao terminar.
6. **Estados explícitos.** Vazio, carregamento, erro e sucesso têm texto e acção próprios; nada falha em silêncio.

## 3. Âmbito aprovado

- **Selecção directa** na leitura normal, sem botão de modo; a barra flutuante aparece ao seleccionar.
- **Selecção de texto por toque**, com barra flutuante de quatro cores, «Escrever nota», «Marcador» e «Cancelar».
- **Editor de nota de selecção** e **editor de nota de página inteira**.
- **Marcador/ícone** sobre o texto ou na página, com abertura por toque.
- **Lista «As minhas notas»**, agrupada por livro, com filtros por livro e por cor, abrir/editar/apagar.
- **Progresso** por livro, «continuar onde parei», percentagem e estado concluído.
- **Favoritos** na «A minha biblioteca» autenticada, com coração nos cartões, filtro e lista.
- **Estados vazios, carregamento, erro, acessibilidade e `prefers-reduced-motion`**.
- **Quatro cores de nota**: marfim, areia, cacau e escuro.

Fora do âmbito: implementação, rotas e contratos de backend, exportação de notas, notas de outros leitores, streak/medalhas, avaliações, redesenho do catálogo público e leitura offline.

## 4. Decisões de design

### 4.1 Quatro cores de nota

As quatro opções usam apenas a paleta oficial. O realce e o marcador podem usar opacidade da mesma cor; não é introduzido nenhum valor novo na identidade.

| Nome   | Token      | Amostra   | Realce no texto             | Sublinhado | Marcador                                  |
| ------ | ---------- | --------- | --------------------------- | ---------- | ----------------------------------------- |
| Marfim | `ivory`    | `#F9F5E9` | `rgba(249, 245, 233, 0.90)` | `#513B2D`  | fundo marfim, contorno cacau, ícone cacau |
| Areia  | `sand`     | `#EFDFC6` | `rgba(239, 223, 198, 0.92)` | `#513B2D`  | fundo areia, ícone cacau                  |
| Cacau  | `cocoa`    | `#513B2D` | `rgba(81, 59, 45, 0.18)`    | `#513B2D`  | fundo cacau, ícone marfim                 |
| Escuro | `espresso` | `#2A1C13` | `rgba(42, 28, 19, 0.14)`    | `#2A1C13`  | fundo escuro, ícone marfim                |

Regras:

- **Areia é a cor por omissão.** É a mais legível sobre a folha de leitura.
- **Marfim** usa contorno visível, porque o preenchimento coincide com o papel. Serve para notas discretas e não deve ser a única indicação de selecção.
- **Cacau e escuro** usam realce translúcido; o sublinhado e o marcador carregam o contraste.
- A cor nunca é o único sinal: cada opção tem nome acessível e o marcador tem forma própria.
- O nome persistido mantém-se `ivory`, `sand`, `cocoa` ou `espresso`; `clay` deixa de ser usado na interface.

**Contrato com o modelo (#77):** a UI da M4 usa uma lista explícita de quatro cores e não chama `NoteColor::options()`, que ainda devolve os cinco casos do modelo. `clay` é tratado como legado: não é criado nem mostrado; se existir uma nota antiga com esse valor, é apresentada como `sand`. A remoção de `clay` do enum, da factory e dos testes está na #90.

### 4.2 Selecção directa

O texto é seleccionável na leitura normal, sem um botão de modo.

- **Mobile:** long-press selecciona a palavra e abre a barra; arrastar os handles ajusta o início/fim.
- **Desktop:** arrastar sobre o texto selecciona; a barra aparece junto à selecção.
- **Enquanto há selecção ou editor aberto:** swipe, pinça, duplo toque e pan ficam suspensos. Ao cancelar, guardar ou fechar, os gestos voltam imediatamente.
- **Editor:** em mobile, cartão centrado sem overlay e com foco automático na textarea/teclado; em desktop, painel lateral direito sem overlay. A página continua visível e não há backdrop a escurecer o leitor. Não é uma folha inferior.
- **Navegação:** com selecção ou editor aberto, as setas e o painel de controlos ficam bloqueados para não perder a nota.
- **Nota de página:** continua a entrar pelo painel de notas do livro, sem selecção.

### 4.3 Marcador = nota sem corpo

Não é criado um modelo novo para marcadores. Um marcador é uma `Note` com `body` nulo:

- **Marcador de selecção:** tem `selected_text` e `position`, sem `body`. Aparece como realce + ícone.
- **Marcador de página:** tem `selected_text` e `position` nulos, sem `body`. Aparece como separador «Nota» no canto da página.
- **Nota:** tem `body` preenchido; pode ter ou não selecção.
- **Nota de página:** tem `body` e não tem `selected_text`; `position` é nulo.

Na lista, o rótulo depende do que existe: com selecção e sem corpo é «Marcador»; sem selecção e com corpo é «Nota da página N»; sem selecção e sem corpo é «Marcador da página N». O mesmo modelo serve a barra flutuante, o editor, a lista e o marcador.

## 5. Ecrãs e fluxos

| Ecrã                                | Ficheiro                                                                                     | Cobre                                                                               |
| ----------------------------------- | -------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| 1 — Leitor em leitura normal        | [`notas-mobile/01-modo-notas.png`](notas-mobile/01-modo-notas.png)                           | Texto seleccionável sem botão de modo; imagem anterior à alteração #95               |
| 2 — Selecção e barra flutuante      | [`notas-mobile/02-selecao-barra.png`](notas-mobile/02-selecao-barra.png)                     | Texto seleccionado, handles, quatro cores, escrever nota, marcador, cancelar        |
| 3 — Editor de nota de selecção      | [`notas-mobile/03-editor-selecao.png`](notas-mobile/03-editor-selecao.png)                   | Trecho citado, cor, texto, guardar/cancelar                                         |
| 4 — Editor de nota de página        | [`notas-mobile/04-nota-pagina.png`](notas-mobile/04-nota-pagina.png)                         | Nota sem selecção, indicador de página, cor, texto                                  |
| 5 — Nota guardada e marcador        | [`notas-mobile/05-nota-guardada.png`](notas-mobile/05-nota-guardada.png)                     | Ícone sobre o texto, popover de leitura, editar, mudar cor, apagar                  |
| 6 — Lista «As minhas notas»         | [`notas-mobile/06-lista-notas.png`](notas-mobile/06-lista-notas.png)                         | Agrupamento por livro, filtros por livro e cor, cartões, metadados                  |
| 7 — A minha biblioteca              | [`notas-mobile/07-minha-biblioteca.png`](notas-mobile/07-minha-biblioteca.png)               | Continuar a ler, progresso, concluído, favoritos, biblioteca autenticada            |
| 8 — Progresso e conclusão no leitor | [`notas-mobile/08-progresso-leitor.png`](notas-mobile/08-progresso-leitor.png)               | Linha de progresso, 100%, folha de fim de livro, rever notas                        |
| 9 — Favoritos                       | [`notas-mobile/09-favoritos.png`](notas-mobile/09-favoritos.png)                             | Lista de favoritos, filtros, progresso por livro, estado vazio                      |
| 10 — Notas vazias                   | [`notas-mobile/10-estado-notas-vazias.png`](notas-mobile/10-estado-notas-vazias.png)         | Estado inicial sem notas, com acção para a biblioteca                               |
| 11 — Filtro sem resultados          | [`notas-mobile/11-estado-filtro-vazio.png`](notas-mobile/11-estado-filtro-vazio.png)         | Estado vazio de filtros por livro/cor                                               |
| 12 — Erro ao carregar notas         | [`notas-mobile/12-estado-erro-notas.png`](notas-mobile/12-estado-erro-notas.png)             | Erro recuperável, sem códigos técnicos                                              |
| 13 — Favoritos vazios               | [`notas-mobile/13-estado-favoritos-vazios.png`](notas-mobile/13-estado-favoritos-vazios.png) | Estado inicial sem favoritos, com acção para o catálogo                             |
| 14 — Carregamento de notas          | [`notas-mobile/14-estado-carregamento.png`](notas-mobile/14-estado-carregamento.png)         | Esqueletos sem salto de layout, sem conteúdo privado                                |

> **Actualização #95:** o modo Notas dedicado foi substituído por selecção directa. Os ecrãs 01–05 são a referência visual anterior; a especificação textual e as capturas reais em `docs/qa/notas-selecao/` prevalecem.

### 5.1 Fluxo de selecção

1. Leitor faz long-press no telemóvel ou arrasta no desktop sobre o texto.
2. O texto fica realçado com handles e aparece a barra flutuante acima da selecção.
3. A barra mostra as quatro cores, «Escrever nota», «Marcador» e «Cancelar».
4. Tocar numa cor muda o realce imediatamente, como pré-visualização.
5. «Escrever nota» abre o editor flutuante (centrado em mobile, lateral em desktop) com o trecho citado. «Marcador» guarda uma nota sem corpo. «Cancelar» limpa a selecção e devolve os gestos.
6. O foco vai automaticamente para a textarea e o teclado abre em mobile.
7. Guardar fecha o diálogo, mantém o realce e o marcador, e mostra uma confirmação discreta.

### 5.2 Fluxo de nota de página

- No painel de notas, o botão «Nota da página» abre o editor sem selecção.
- O editor identifica «Página 14 · sem selecção» e explica que a nota fica ligada à página inteira.
- Guardar cria uma nota com `selected_text = null` e `position = null`; a página mostra o separador «Nota» no canto superior direito.
- Tocar no separador abre o mesmo popover de leitura.

### 5.3 Fluxo de marcador

- Um marcador de selecção guarda `selected_text`, `position` e `body = null`.
- O ícone aparece no fim do último rectângulo da selecção; o texto mantém o realce da cor escolhida.
- Tocar no ícone abre o popover com o trecho, a nota (se existir), «Editar», «Mudar cor» e «Apagar».
- Um marcador de página usa o separador «Nota»; não é um segundo modelo nem uma tabela de bookmarks.

### 5.4 Fluxo de lista

- «As minhas notas» agrupa por livro e ordena por data descendente.
- Cada cartão mostra: cor, trecho seleccionado (ou «Nota da página N» / «Marcador» / «Marcador da página N», pela regra da secção 4.3), corpo quando existe, página e data.
- Filtros: livro (dropdown) e cor (quatro opções + «Todas»). Os filtros combinam-se.
- «Mais opções» abre «Abrir», «Editar» e «Apagar». Apagar pede confirmação e oferece «Anular» durante cinco segundos.
- Abrir uma nota salta para a página e para a posição relativa; se a nota for de página, abre a página no topo.
- A lista não mostra notas de outros leitores e não existe no painel de administração.

### 5.5 Fluxo de progresso e retoma

- A «A minha biblioteca» mostra «Continuar a ler» com o último livro, a página e a percentagem.
- A percentagem da M4 é **linear**: `last_page / page_count`, arredondada ao inteiro. Páginas distintas e `PageRead` ficam para a M5 (#80); a UI não lê nem calcula esse modelo.
- «Continuar» abre a última página registada. Se o livro estiver concluído, a acção passa a «Reler» e começa na página 1.
- O leitor mostra uma linha de progresso de 3 px e a etiqueta `22% · p. 14 de 64`; não há controlo interactivo nessa linha.
- No fim, a folha «Chegaste ao fim» mostra 100%, o selo de conclusão e «Rever as minhas notas».

### 5.6 Fluxo de favoritos

- O coração aparece nos cartões da «A minha biblioteca» e na lista de favoritos.
- Tocar alterna de imediato (optimista). Se a gravação falhar, o coração volta ao estado anterior e aparece uma mensagem.
- O filtro «Favoritos» mostra só os livros favoritados; a lista mantém o progresso e o estado de conclusão.
- O estado vazio explica como favoritar e oferece «Explorar catálogo».
- Favoritos são privados: não há contador público nem exposição no painel.

## 6. Gestos e conflitos

| Gesto            | Leitura normal                            | Com selecção/editor                     |
| ---------------- | ----------------------------------------- | --------------------------------------- |
| Swipe horizontal | Página seguinte / anterior                | Suspenso enquanto houver selecção/editor |
| Scroll vertical  | Avançar / recuar na vista contínua        | Suspenso enquanto houver selecção/editor |
| Pinça            | Zoom contínuo                             | Suspenso enquanto houver selecção/editor |
| Duplo toque      | Alternar ajuste à largura ↔ zoom ampliado | Suspenso enquanto houver selecção/editor |
| Pan              | Mover a página ampliada                   | Suspenso enquanto houver selecção/editor |
| Long-press       | —                                         | Seleccionar a palavra e abrir a barra   |
| Arrastar         | Pan quando ampliado                       | Ampliar a selecção por palavras         |
| Arrastar handles | —                                         | Ajustar início/fim da selecção          |

Regras:

- A selecção suspende swipe, pinça, duplo toque e pan enquanto existir; ao cancelar/guardar/fechar, tudo volta.
- O editor flutuante bloqueia os gestos do leitor e prende o foco; a textarea recebe foco automático.
- Não existe modo Notas dedicado; a selecção é o único gesto de arrasto quando o texto está seleccionado.
- `prefers-reduced-motion` remove animações de abertura/fecho do diálogo, da barra e do marcador; as mudanças são instantâneas.
- Os handles têm 11 px visuais e uma área de toque de 44×44 px, para não exigir precisão de pixel.

## 7. Posição relativa, zoom e rotação

A nota usa o campo `position` já existente: uma lista de rectângulos normalizados `{x, y, width, height}`, com valores entre 0 e 1 relativos à página.

- **Selecção multi-linha:** um rectângulo por linha, na ordem de leitura.
- **Marcador:** ancorado ao canto superior direito do último rectângulo, com um deslocamento de 2 px.
- **Nota de página:** `position = null`; o separador fica no canto superior direito da página.
- **Zoom:** os rectângulos vivem dentro da transformação da página; o marcador acompanha a posição, mas o ícone é contra-escalado para manter 22 px visuais e 44×44 px de toque.
- **Rotação:** a normalização é feita sobre a página já rodada, tal como é apresentada. Se a rotação mudar, a posição é recalculada a partir das dimensões apresentadas, não dos pixels do canvas.
- **Redimensionamento:** a posição mantém-se porque é relativa; não há migração de coordenadas.
- **Página em falta ou substituída:** se a página não existir, a nota continua na lista com «Página indisponível» e não é apagada.
- **Precisão:** guardar com quatro casas decimais é suficiente; a UI não arredonda a posição ao guardar.

Não é necessário alterar o esquema da tabela `notes`; o formato actual já suporta vários rectângulos e `position = null`.

## 8. Lista, filtros e estados

### 8.1 Cartão de nota

- Barra de cor de 3 px à esquerda.
- Trecho seleccionado em primeiro lugar; se não houver, «Nota da página N» ou «Marcador da página N», pela regra da secção 4.3.
- Corpo da nota numa linha, quando existe.
- Metadados: página e data.
- Acção «Mais opções» com 44×44 px.

### 8.2 Estados

| Estado                 | Onde                  | Texto e comportamento                                                                 |
| ---------------------- | --------------------- | ------------------------------------------------------------------------------------- |
| Carregamento           | Lista, biblioteca     | Esqueletos com a forma dos cartões; sem saltos de layout                              |
| Lista vazia            | «As minhas notas»     | «Ainda não tens notas.» + «As notas que escreveres no leitor aparecem aqui.»          |
| Filtro vazio           | «As minhas notas»     | «Sem notas para estes filtros.» + «Limpar filtros»                                    |
| Erro ao carregar notas | Lista                 | «Não foi possível carregar as tuas notas.» + «Tentar novamente»                       |
| Erro ao guardar        | Editor                | «Não foi possível guardar a nota.» + «Tentar novamente»; o texto fica no editor       |
| Erro ao apagar         | Lista/popover         | «Não foi possível apagar a nota.» + «Tentar novamente»                                |
| Nota já apagada        | Lista/popover         | «Esta nota já não existe.» + actualizar a lista                                       |
| Sem ligação            | Lista/editor          | «Sem ligação. Tenta novamente quando estiveres online.»; não promete gravação offline |
| Sessão expirada        | Qualquer ecrã privado | «A tua sessão expirou. Entra novamente.»; sem conteúdo privado visível                |
| Biblioteca vazia       | «A minha biblioteca»  | «Ainda não tens livros.» + «Explorar catálogo»                                        |
| Progresso indisponível | «A minha biblioteca»  | «Não foi possível carregar o progresso.» + «Tentar novamente»                         |
| Sem favoritos          | «Favoritos»           | «Ainda não tens favoritos.» + «Toca no coração de um livro…»                          |
| Erro ao favoritar      | Cartão                | «Não foi possível actualizar os favoritos.»; coração volta ao estado anterior         |

Os ecrãs 10–14 mostram os estados vazios, o erro de carregamento e os esqueletos com a mesma composição e os mesmos tokens.

Regras:

- Nenhum estado mostra códigos técnicos, stack traces ou detalhes de outro leitor.
- As mensagens de erro usam cacau/escuro; não há vermelho na paleta. O ícone e o texto carregam o significado.
- O carregamento nunca mostra conteúdo privado de outra conta.
- A lista mantém o scroll e os filtros depois de editar ou apagar.

## 9. Acessibilidade

- Áreas de toque mínimas de **44×44 px**: corações, «Mais opções», handles, marcadores e botões do diálogo.
- Todos os controlos têm rótulo acessível; os swatches têm nome («Marfim», «Areia», «Cacau», «Escuro») e estado seleccionado.
- A selecção é anunciada: «3 palavras seleccionadas»; a barra flutuante é um `toolbar` com nome.
- O editor é um `dialog` não-modal com foco automático, título associado, labels para cor e texto, e devolução do foco ao fechar; `Escape` ou clique fora fecham.
- A cor não é o único indicador: o marcador tem forma, a lista tem nome da cor e o sublinhado acompanha o realce.
- Contraste: texto escuro sobre marfim/areia; marfim sobre cacau/escuro; o realce translúcido nunca substitui o contraste do texto.
- Texto com tamanho dinâmico: a lista e o editor crescem sem cortar o corpo da nota; o diálogo passa a scroll interno.
- `prefers-reduced-motion`: sem animações do diálogo, barra, marcador ou progresso; transições instantâneas.
- Alternativa à selecção: a nota de página está sempre disponível para quem não consegue seleccionar texto ou usa leitor de ecrã.

## 10. Privacidade

- Cada nota pertence a um único leitor. A lista, o popover e o editor só mostram notas do utilizador autenticado.
- Não existe rota nem ecrã de notas no painel de administração; nem admin nem developer as podem listar.
- A lista não é indexada, não é partilhada e não aparece em emails, notificações ou analytics.
- O texto da nota não entra em logs. Se for necessário diagnosticar, registar apenas o id da operação, nunca o conteúdo.
- Respostas e cache de notas são privadas; ao terminar sessão, a UI limpa o estado local.
- Favoritos e progresso seguem a mesma regra: são dados pessoais, não públicos.
- Apagar a conta elimina notas, favoritos e progresso por cascata.

## 11. Tokens e componentes

Os valores completos estão em [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md), secção «Notas, progresso e favoritos (M4)». Resumo:

- **Cores:** apenas `#F9F5E9`, `#EFDFC6`, `#513B2D` e `#2A1C13`, com opacidades derivadas.
- **Tipografia:** Playfair Display em títulos; EB Garamond na leitura e no corpo das notas; Plus Jakarta Sans na interface.
- **Marcador:** 22×22 px visuais, raio 5 px, área de toque 44×44 px.
- **Barra flutuante:** fundo marfim, contorno areia, raio 12 px, sombra `0 14px 40px rgba(42, 28, 19, 0.16)`.
- **Editor:** mobile com cartão centrado, largura `min(92vw, 460px)`, sem overlay e sombra leve; desktop com painel lateral direito de `min(360px, 38vw)`, sem overlay.
- **Progresso:** linha de 3 px areia com preenchimento cacau; etiqueta em Plus Jakarta Sans 9–11 px.
- **Coração:** contorno cacau em repouso; preenchido cacau quando favorito; 44×44 px de toque.
- **Chips:** areia em repouso; cacau com texto marfim quando activo.

## 12. Como reproduzir as imagens

As composições estão em [`notas-mobile/src/screens.html`](notas-mobile/src/screens.html). Cada ecrã abre com `?screen=N` e é exportado a 2× (780×1688) com Chrome headless:

```bash
chrome --headless=new --hide-scrollbars \
  --force-device-scale-factor=2 --window-size=390,844 \
  --screenshot=docs/design/notas-mobile/01-modo-notas.png \
  "file:///…/docs/design/notas-mobile/src/screens.html?screen=1"
```

O HTML é a fonte de verdade para espaçamento, tipografia e cópia; os PNGs são a referência visual versionada. O projecto Stitch serve para exploração e ligação, mas não é a fonte dos valores finais: o servidor acrescenta tokens Material 3 fora da paleta, pelo que as cores foram fixadas no HTML antes da exportação.

## 13. Mapa ecrã → critério de aceitação (#76)

| Critério                                                                                      | Coberto por                                                |
| --------------------------------------------------------------------------------------------- | ---------------------------------------------------------- |
| Ecrãs para selecção, nota de selecção, nota de página, marcador, lista, progresso e favoritos | Ecrãs 1–9                                                  |
| Ecrãs de estados vazios, erro e carregamento                                                  | Ecrãs 10–14                                                |
| Gestos e conflitos com swipe/pinça definidos                                                  | Secção 6                                                   |
| Posição relativa e comportamento com zoom/rotação                                             | Secção 7                                                   |
| Paleta, tipografia, ícones e espaçamento nos tokens existentes                                | Secções 4.1 e 11 + `leitor-mobile-tokens.md`               |
| Estados vazios/erro cobertos                                                                  | Secção 8                                                   |
| Acessibilidade e `prefers-reduced-motion`                                                     | Secção 9                                                   |
| Documento versionado e ligado no repositório                                                  | Este documento + PNGs + HTML + links em `leitor-mobile.md` |
| Notas privadas sem exposição a outro leitor                                                   | Secção 10                                                  |

## 14. Fora do âmbito / futuro

- Implementação, migrações e endpoints: ficam para as issues de implementação da M4.
- Exportação de notas e partilha: depois da v1.
- Notas de outros leitores, contadores públicos e moderação: não existem.
- Streak, medalhas, avaliações e cupões: M5/M6.
- Redesenho do catálogo público: o catálogo actual mantém-se; a «A minha biblioteca» é a superfície autenticada desta issue.
- Leitura offline e sincronização de notas offline: não suportadas.

## 15. Referências

- [`leitor-mobile.md`](leitor-mobile.md) — leitor, gestos base, estados e âmbito da M1.
- [`leitor-mobile-tokens.md`](leitor-mobile-tokens.md) — paleta, tipografia, espaçamento, forma e componentes.
- [`PLANO.md`](../../PLANO.md) — secções 3.4 (Leitor), 3.5 (Notas), 3.6 (Progresso) e 8 (riscos).
- [`docs/quality.md`](../quality.md) — Definition of Done.
- [`docs/design/notas-mobile/`](notas-mobile/) — exportações PNG.
