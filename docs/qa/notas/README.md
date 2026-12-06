# Evidências físicas da validação da M4 — #82

Capturas tiradas no telemóvel físico durante a validação da M4.

## Ambiente

- **Dispositivo:** Redmi 14C (2409BRN2CA), 4 GB de RAM.
- **Sistema:** Android 16.
- **Browser:** Chrome 158.0.8127.92.
- **Rede:** Wi-Fi local `NDias_Home`.
- **Aplicação:** `dev` em `b84a543` (UX de selecção directa do #96), servida em `http://192.168.0.187:8001`. As capturas físicas 03–06 foram tiradas em `ff2b4f0`, antes do #96; a 06 é histórica do editor em folha inferior.
- **Contas:**
  - `leitor@laudi.test` — compra aprovada de `demo-m2`;
  - `leitor2@laudi.test` — sem compra;
  - `admin@laudi.test` — administrador;
  - `developer@laudi.test` — developer.

As imagens foram recebidas por WhatsApp e mantêm a compressão original. Não há dados reais nem credenciais nas capturas.

## Actualização #96

O fluxo de notas mudou depois das primeiras capturas físicas: o botão «Anotar» foi removido, o texto passou a ser seleccionável na leitura normal e o editor passou a ser um diálogo flutuante. As capturas `09`–`12` foram tiradas já com esta experiência no Redmi 14C. A captura `06` fica como histórico do editor em folha inferior do fluxo anterior.

## Capturas

| Ficheiro | Evidência |
| --- | --- |
| `01-painel-developer-sem-notas-redmi-14c.jpeg` | Painel do developer autenticado, sem recursos de notas. |
| `02-painel-admin-sem-notas-redmi-14c.jpeg` | Painel do administrador autenticado, sem recursos de notas. |
| `03-marcador-paisagem-redmi-14c.jpeg` | Leitor em paisagem, com o marcador da nota e o separador «Nota» na página. |
| `04-marcador-retrato-redmi-14c.jpeg` | O mesmo marcador em retrato, depois da rotação do dispositivo. |
| `05-livro-continuar-redmi-14c.jpeg` | Página do `demo-m2` com progresso `33% · p. 1 de 3`, botão «Continuar a ler» e coração de favorito visível. |
| `06-editor-fluxo-anterior-redmi-14c.jpeg` | Editor de nota de selecção do fluxo anterior (folha inferior), com o trecho citado, cor escolhida, texto preenchido e teclado aberto. Guardado como histórico; o fluxo actual é o do #96. |
| `07-biblioteca-favorito-mobile.png` | Biblioteca com 1 favorito, progresso `33% · p. 1 de 3`, «Continuar a ler» e confirmação «Livro adicionado aos favoritos.» |
| `08-biblioteca-favoritos-vazio-mobile.png` | Estado «Ainda não tens favoritos» numa conta sem favoritos. |
| `09-selecao-direta-barra-redmi-14c.jpeg` | Selecção directa na leitura normal, sem «Anotar», com a barra flutuante de cores e «Escrever nota» acima do rodapé. |
| `10-editor-flutuante-teclado-redmi-14c.jpeg` | Editor flutuante vazio, com a `textarea` focada e o teclado aberto. |
| `11-editor-flutuante-preenchido-redmi-14c.jpeg` | Editor flutuante com trecho seleccionado, cor escura e texto preenchido. |
| `12-painel-notas-redmi-14c.jpeg` | Painel de notas do livro com a nota criada e acções de editar/apagar. |
| `defeitos/01-barra-nativa-sobreposta-antes-correcao.jpeg` | Registo do defeito encontrado antes da correcção: a barra nativa do Android tapava a barra de notas. |

## Resultado

- Selecção directa, barra, editor e nota de selecção: **PASS** — capturas 09–12. O teclado abriu com o campo focado.
- Marcador depois de rotação: **PASS** — capturas 03 e 04.
- Marcador depois de zoom e recarregamento: **PASS**, confirmado no dispositivo; não há captura dedicada para os dois passos.
- Swipe, pinça, duplo toque e pan no modo Notas: **PASS**, confirmado manualmente no dispositivo; não há vídeo.
- Progresso, «Continuar a ler»: **PASS** — captura 05.
- Favorito visível na página do livro: **PASS** — captura 05.
- Favoritos na biblioteca e estado vazio: **PASS** — capturas 07 e 08, em viewport móvel do Chrome.
- Outro leitor sem notas: **PASS**, confirmado na sessão `leitor2`; a captura equivalente está em [`../notas-selecao/07-outro-leitor-sem-notas-mobile.png`](../notas-selecao/07-outro-leitor-sem-notas-mobile.png).
- `admin`/`developer` sem notas: **PASS** — capturas 01 e 02.
- Nota de página, lista, filtros, edição e remoção: **PASS** — evidências em [`../notas-pagina/`](../notas-pagina/README.md).
- Progresso e conclusão: **PASS** — evidências em [`../progresso/`](../progresso/README.md).

## Defeito encontrado e corrigido

No Redmi 14C, a barra nativa de selecção do Android («Copiar», «Selecionar tudo», …) sobrepunha-se à barra da nota. A correcção em `resources/css/reader-notes.css` fixa a barra da nota acima do rodapé em ecrãs móveis, deixando «Escrever nota», cores, marcador e cancelar sempre alcançáveis.

A imagem em `defeitos/` mostra o estado anterior. Depois da correcção, o fluxo de selecção e o editor foram novamente usados com sucesso no dispositivo.

## Limitações

- As capturas foram comprimidas pelo WhatsApp.
- Alguns cenários foram confirmados manualmente sem captura dedicada; ficam identificados acima.
- A captura de ecrã não mostra a posição do dedo durante a selecção nem o vídeo dos gestos.
