# Validação do M1 — leitor em telemóveis

Este documento regista a validação do leitor móvel do M1 (#30), incluindo a matriz de telemóveis, os tempos medidos, a camada de texto e os defeitos encontrados. Complementa o [`docs/design/leitor-mobile.md`](design/leitor-mobile.md) e o [`docs/adr/0002-leitor-pdfjs.md`](adr/0002-leitor-pdfjs.md).

## Âmbito

- Leitura página a página e contínua numa amostra real.
- Presença e alinhamento da camada de texto. A selecção por toque fica para o M4.
- Tempo até à primeira página e até à página seguinte.
- Estados de erro, acesso não autorizado e fim do livro.
- Correção de bloqueios. O defeito da troca de vista encontrado no iPhone foi corrigido neste PR.

## Matriz de telemóveis

| Perfil | Dispositivo | SO / navegador | Rede | Primeira página | Página seguinte | CLS | Camada de texto |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Telemóvel de referência | iPhone | iOS 18.7 / Safari 27 (390×844, DPR 3) | Wi-Fi | `page_ready` 1 157–1 805 ms; mediana 1 674 ms (5 páginas) | `page_render_done` 8–22 ms; `prefetch_done` 109–244 ms | não medido | não registada na sessão |
| Android de gama baixa | Redmi 14C (2409BRN2CA) | Android 16 / Chrome 158.0.8127.92 (450×910 CSS, DPR 1,6) | Wi-Fi local, cache frio | 6,2 s até ao primeiro canvas | 2,0 s após o toque | 0 | presente e alinhada |
| Android de gama baixa | Redmi 14C (2409BRN2CA) | Android 16 / Chrome 158.0.8127.92 | Fast 3G emulada (1,6 Mbps, 150 ms) | 16,9 s | 9,4 s | 0 | presente e alinhada |
| Controlo de laboratório | Chrome desktop | Chromium 158, viewport 390×844, DPR 2 | Slow 3G emulada (500 kbps, 400 ms) | 40,4 s (40,0–43,5 s) | 22,7 s (22,7–23,4 s) | 0 | presente e alinhada |

Notas:

- Os valores do iPhone vêm da sessão de 2026-12-01 registada na #30. As páginas do demo tinham 762–769 bytes.
- No Redmi, a primeira medição foi feita com a cache do browser desactivada (primeira visita). Numa visita repetida, com cache quente, o primeiro canvas apareceu em 2,7–3,9 s e a página seguinte em 3,7–4,3 s. Esta medição começa depois do commit da navegação, pelo que não é directamente comparável com a coluna de cache frio.
- O perfil Slow 3G foi medido no servidor de desenvolvimento, que não comprime os assets. Serve como limite superior, não como previsão de produção.
- A RAM e o PSS foram medidos na #28: delta de +100,8 a +125,2 MB em 4 de 5 repetições (mediana +111,5 MB), pico de 693,3 MB de PSS e 501 MB livres de 3 646 MB. Ver [`docs/adr/0002-leitor-pdfjs.md`](adr/0002-leitor-pdfjs.md).

## Camada de texto

Medição no Redmi 14C, página 1 da fixture `texto-simples.pdf`:

- 3 `span` na camada de texto, com o conteúdo esperado: «Laudi Maison - fixture sintetica - pagina 1», «Texto seleccionavel para testar a camada de texto.» e «Sem dados reais. Sem dados pessoais.».
- Rectângulo do canvas: 410 × 579,8 px. Rectângulo da camada: 410 × 579 px. A diferença de 0,8 px vem do arredondamento do `height` da folha; a origem e a largura coincidem.
- A página 2 da mesma amostra é uma imagem sem camada de texto (`sem-texto.pdf`). O leitor mostra a página e a camada fica vazia, como esperado; não há erro nem bloqueio da leitura.

A captura [`redmi-14c-pagina-1.png`](qa/leitor-mobile/redmi-14c-pagina-1.png) mostra o texto da fixture sobre o canvas. A selecção por toque não faz parte deste âmbito.

## Sem saltos

- CLS 0 no Redmi em Wi-Fi e em Fast 3G, e no Chrome em Slow 3G.
- A troca de vista mantém a página actual: na página 2, a vista contínua abre com URL `/leitor/spike-reader/2`, indicador `2 / 2`, `scrollTop` 612 e a página 2 na faixa central. O canvas aparece em 547 ms.
- O regresso à vista página a página mantém `2 / 2`; o canvas reaparece em 3,6 s no Redmi (reparse do PDF.js), sem mudar de página.
- O observador da vista contínua já não dispara para a página 1 durante a inicialização. A vista é posicionada por `useLayoutEffect` antes de o browser calcular as interseções.

Capturas: [`redmi-14c-continua-pagina-2.png`](qa/leitor-mobile/redmi-14c-continua-pagina-2.png) e [`redmi-14c-voltar-pagina-2.png`](qa/leitor-mobile/redmi-14c-voltar-pagina-2.png).

## Funcionalidades verificadas

| Verificação | Resultado | Onde |
| --- | --- | --- |
| Swipe horizontal página 1 → 2 | passa para a página 2 e actualiza o indicador | Chrome, viewport de telemóvel |
| Zoom por duplo toque e reposição | 2,5× e regresso a 1× | Chrome, viewport de telemóvel |
| Zoom no iPhone | 3,02× e reposição | sessão iPhone |
| Fim do livro | «Parabéns, concluiu a leitura!», «Rever páginas anteriores» e «Regressar à Biblioteca» | Redmi e Chrome |
| Acesso não autorizado | painel com «Acesso não autorizado», «Rever páginas anteriores» e «Regressar à Biblioteca» | Chrome (pré-visualização limitada a 1 página) |
| Erro de rede | cartão «Não foi possível carregar a página» com «Tentar novamente» e «Regressar à Biblioteca» | Chrome (pedido bloqueado) |
| Movimento reduzido | não repetido nesta sessão; comportamento coberto por `useReducedMotion` e pelas transições CSS | — |

O estado de erro foi corrigido na #50: a mensagem deixou de prometer que a página actual se mantinha disponível. O cartão limita-se a indicar que a página não carregou e mantém «Tentar novamente» e «Regressar à Biblioteca». A captura de erro foi actualizada com a nova mensagem.

Capturas de controlo dos estados, em Chrome com viewport de telemóvel: [`emulacao-erro-rede.png`](qa/leitor-mobile/emulacao-erro-rede.png), [`emulacao-acesso-negado.png`](qa/leitor-mobile/emulacao-acesso-negado.png) e [`emulacao-fim-do-livro.png`](qa/leitor-mobile/emulacao-fim-do-livro.png). Não substituem as capturas do Redmi; servem para documentar estados que não foram fotografados no dispositivo.

## Decisão sobre a cache

`MAX_CACHED_PAGES` mantém-se em 3. O pré-carregamento continua a pedir apenas a página seguinte; a cache é um buffer limitado das últimas páginas, não um prefetch de três páginas em paralelo. Nas páginas divididas do pipeline (#25) os ficheiros são pequenos; no spike, o PDF de 36 MB é uma única página, pelo que não há cache de várias cópias desse ficheiro. Se as páginas reais crescerem, a decisão deve ser revista com uma medição de memória própria.

## Limitações

- Só foi testado um Android físico. O iPhone é o segundo telemóvel real; não houve um Android de gama média disponível.
- O iPhone não forneceu capturas nesta sessão; os valores de tempo são os registados na #30.
- As capturas do Redmi mostram a barra do Chrome. A página 2 é uma imagem sem texto por desenho da fixture; a página 1 é a prova da camada de texto.
- O perfil Slow 3G do Chrome usa os assets sem compressão do servidor de desenvolvimento. Não deve ser lido como o tempo de produção.
- A medição de cache quente no Redmi começa depois do commit da navegação; a de cache frio começa no início do documento. Os dois valores não são directamente comparáveis.
- O Redmi tinha muitos separadores abertos no Chrome, o que inflaciona valores absolutos de memória. As medições de memória da #28 já tinham esta limitação.

## Critérios de aceitação da #30

- [x] A matriz de telemóveis está preenchida (iPhone, Redmi 14C e rede lenta).
- [x] A leitura de uma amostra funciona sem saltos (CLS 0; troca de vista mantém a página).
- [x] A camada de texto está presente e alinhada com o canvas; a selecção por toque fica para o M4.
- [x] O desempenho em gama baixa está medido (Wi-Fi e Fast 3G, cache frio e quente).
- [x] Os bloqueios encontrados estão corrigidos ou registados (vista contínua corrigida; #50 aberta).
- [x] Existem capturas em ecrã de telemóvel (Redmi 14C, em [`qa/leitor-mobile/`](qa/leitor-mobile/)).
