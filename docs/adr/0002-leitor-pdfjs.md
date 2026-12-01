# 0002. Leitor de PDF no telemóvel com PDF.js

- **Estado:** Aceite para o spike; validação funcional no Redmi 14C concluída. Medições iniciais de tempo/tamanho recolhidas; memória e mediana **pendentes na #30**
- **Data:** 2026-11-30
- **Actualizado:** 2026-12-01
- **Marco:** M1 · Leitor (teste de risco + MVP)
- **Issue:** #28 (spike) · relacionada com #26 (servir páginas), #27 (desenho do leitor) e #29 (leitor MVP, concluída) · medições iniciais recolhidas; memória/mediana pendentes na #30

## Contexto

O leitor mostra as páginas dos Ebooks no telemóvel. A ADR `0001` decidiu que o servidor divide o PDF em páginas com `qpdf`, preservando o texto. Falta decidir como o browser desenha essas páginas e como se selecciona texto por toque, porque é a maior incerteza técnica do M1 (`PLANO.md` §8).

O spike tinha de responder a quatro perguntas:

1. O PDF.js 6 desenha as páginas de forma legível no telemóvel?
2. A camada de texto fica alinhada com o canvas e permite seleccionar texto por toque?
3. A rotação da página é tratada correctamente?
4. Que estratégia de carregamento e pré-carregamento usar na primeira versão?

## Pergunta

Usar PDF.js como motor de renderização do leitor, com canvas e camada de texto, servindo as páginas pelo endpoint da #26?

## Critérios

1. Renderização legível num telemóvel real.
2. Selecção de texto por toque, alinhada com o canvas.
3. Rotação e escala correctas ao mudar o tamanho do viewport.
4. Carregamento controlado: sem renders concorrentes nem recursos abandonados.
5. Medições disponíveis no próprio protótipo, sem as inventar.
6. Dependência verificável (licença, versão, tamanho).

## Metodologia

### Protótipo

- Dependência: `pdfjs-dist ^6.5.438` (versão 6.5.438 instalada).
- Rota `/spike/pdf/{ebook}/{page}`, registada apenas em `local` e `testing`. O controller valida Ebook publicado e página existente, e renderiza `Spike/PdfTest` com a URL da página obtida de `leitor.pagina`.
- O conteúdo PDF é servido exclusivamente pela #26, com autorização, degustação, compra, cache privada (`no-store`) e throttling.
- `usePdfPage.ts`: `getDocument({ url })`, `getPage(1)`, escala ajustada à largura do ecrã, `getTextContent()`, destruição do `loadingTask` no cleanup e guardas contra resultados obsoletos.
- `PdfPageViewer.tsx`: `page.render({ canvas, viewport, transform })` com cancelamento, e `new TextLayer({ textContentSource, container, viewport })` com `--total-scale-factor`, `--min-font-size`, `--font-height`, `--scale-x` e `--rotate`, igual à folha de estilos do PDF.js 6 (`web/pdf_viewer.css`).
- Painel de medições: tempo de documento, de obtenção da página, de render, de camada de texto e tamanho dos recursos transferidos.

### Teste em dispositivo

- Dispositivo: **Redmi 14C**, **4 GB de RAM**, **Android 16**, **Chrome 158.0.8127.92** (dados confirmados pelo utilizador), ligado à rede local ao servidor Laravel em `0.0.0.0:8000`. É o dispositivo de gama baixa de referência usado na validação.
- Ficheiro de teste: `Laudi Maison.pdf`, 22 páginas, 37 330 985 bytes, páginas de 1190 × 1684 pt, com fontes e `ToUnicode` (camada de texto presente). Está registado localmente como página 1 de um Ebook de teste; **não está versionado**.
- Protocolo acordado com o utilizador: abrir a página, verificar renderização, tentar seleccionar texto por toque, comparar o texto seleccionado com o visível, e verificar a rotação. O utilizador confirmou no dispositivo os critérios funcionais (renderização, selecção de texto, alinhamento e rotação). Os critérios documentais — estratégia de pré-carregamento e decisão com riscos/alternativas — estão registados neste ADR e não são verificações de dispositivo.

## Resultados

Resultados **confirmados pelo utilizador** no Redmi 14C (4 GB de RAM, Android 16, Chrome 158.0.8127.92):

| Verificação | Resultado |
| --- | --- |
| Renderização da página no telemóvel | Aprovada |
| Selecção de texto por toque | Aprovada |
| Alinhamento da camada de texto com o canvas | Aprovado |
| Rotação | Aprovada |

### Medições no Redmi 14C

Uma execução no Redmi 14C, com o PDF completo de teste e o servidor Laravel na rede local, registou os seguintes valores no painel do protótipo:

| Métrica | Valor |
| --- | --- |
| Documento | 6 113 ms |
| Obtenção da página | 15 ms |
| Renderização | 3 128 ms |
| Camada de texto | 88 ms |
| PDF transferido | 36 456,0 KB |
| Worker PDF.js | 1 242,1 KB |

Notas:

- É **uma única execução**, não uma mediana; não foram registadas repetições nem dispersão.
- O PDF transferido corresponde ao ficheiro completo de 37 330 985 bytes (36 456,0 KiB); o worker corresponde a 1 271 915 bytes (1 242,1 KiB).
- O tempo de documento (6 113 ms) inclui a transferência e o parse do PDF completo de 22 páginas; a renderização (3 128 ms) é a fase mais lenta a seguir. Estes valores são de **stress**, não de uma página isolada do pipeline da #25.
- Não foi medida memória. O painel não expõe memória; essa medição continua pendente na #30.

Verificações feitas no código (não no telemóvel):

- Tamanhos de build do PDF.js: `pdf.worker.min.mjs` 1 271 915 bytes; `pdf.min.mjs` 474 284 bytes (ficheiros do pacote; tamanho no build do worker: 1 271,91 kB).
- Tamanho do PDF de teste servido pela #26: 37 330 985 bytes.
- `npm run typecheck` e `npm run lint` sem erros; `npm run build` concluído.
- Teste de feature da rota do spike: Ebook publicado com página → 200 com componente `Spike/PdfTest`; Ebook não publicado → 404; página inexistente → 404.

Não foi medido nesta issue:

- Consumo de memória no Redmi 14C.
- Repetições para mediana e dispersão; os valores acima são de uma única execução.
- Comportamento em dispositivos ainda mais fracos.
- Comportamento com PDFs reais de 2–3 tipos de design (#35) e com páginas divididas pelo pipeline da #25 em condições reais.

## Decisão

**Usar PDF.js 6 (`pdfjs-dist`) no leitor, com canvas para a imagem da página e camada de texto `TextLayer` alinhada por CSS ao canvas.**

Justificação:

- Os resultados relatados no Redmi 14C cobrem os critérios visuais e de interacção: renderização, selecção por toque, alinhamento e rotação.
- A API da versão 6 (`getDocument({ url })`, `render` com `canvas` e `TextLayer` com `textContentSource`) é a que o protótipo usa e compila com TypeScript.
- O PDF.js mantém o worker fora da thread principal e cancela renders e camadas de texto obsoletos, o que se alinha com o cancelamento de navegação no leitor.

### Estratégia inicial de pré-carregamento

**A primeira versão do leitor pré-carrega a página seguinte em segundo plano, nas duas vistas, como definido no design da #27 (PR #37). O spike não implementa o pré-carregamento; a implementação fica na #29.**

Justificação:

1. O design aprovado da #27 (PR #37) especifica o pré-carregamento da página seguinte na vista página a página (§5.1) e o pré-carregamento da seguinte na vista contínua (§5.2). O ADR não pode contradizer o design que a #29 vai implementar.
2. O endpoint da #26 responde com `Cache-Control: private, no-store`. Um `<link rel="prefetch">` ou um `fetch` deixado ao cache do browser não seria reutilizado. O pré-carregamento tem de ser explícito: pedir a página N+1, guardar os bytes em memória (`ArrayBuffer`) e entregá-los ao PDF.js com `getDocument({ data })` quando o utilizador navegar. É uma cache da aplicação, não uma cache HTTP.
3. Cada página é um ficheiro separado (#25), pelo que pré-carregar uma página à frente tem um limite conhecido. Guardar uma única página em memória é aceitável; o limite e o impacto em gama baixa medem-se na #29.
4. A autorização continua a ser decidida no servidor. Se a página N+1 não estiver disponível (403/404), o pré-carregamento falha em silêncio, mantém a página actual e não mostra erro; o utilizador só vê o erro se navegar para essa página.
5. O custo de memória em Android de gama baixa não foi medido. A estratégia é pré-carregar por omissão, mas a #29 deve medir e prever um fallback para carregamento sob pedido se a memória ou o tempo de render piorarem.

Regras para a #29:

- Pré-carregar N+1 só depois de a página N terminar o render, para não competir com a página visível.
- Pré-carregar apenas uma página à frente; na vista contínua, manter no máximo a página seguinte à última visível.
- Não pré-carregar quando `navigator.connection.saveData` estiver activo ou a ligação for `slow-2g`/`2g`.
- Cancelar o pedido e libertar o `ArrayBuffer` ao mudar de página, ao mudar de vista ou ao sair do leitor; chamar `page.cleanup()` e `document.destroy()`.
- Se o pré-carregamento falhar, não bloquear a página actual; tentar de novo apenas quando o utilizador navegar.
- Repetir as medições de tempo e medir memória no Redmi 14C e num Android de gama baixa antes de considerar a estratégia fechada.

## Riscos e pendências

- **Medições iniciais, não fechadas.** Há uma execução de tempo/tamanho no Redmi 14C (tabela acima), mas não há memória, mediana nem repetições. O painel de medições existe no protótipo do spike, não no leitor MVP; terá de ser reintroduzido no leitor ou usado a partir do spike. Repetir e medir memória na #30 antes de dimensionar o pré-carregamento.
- **Gama baixa limitada ao dispositivo de referência.** O Redmi 14C (4 GB de RAM, Android 16, Chrome 158.0.8127.92) foi o dispositivo usado; a validação funcional passou e há uma execução de tempos/tamanhos. Não foram testados dispositivos ainda mais fracos nem medidos memória/mediana, que continuam em falta para dimensionar o pré-carregamento.
- **PDF de teste pesado.** O PDF de teste tem 37 MB com 22 páginas. Em produção, cada página é um ficheiro separado (#25). Os tempos actuais não representam esse cenário e não devem ser usados como referência.
- **Alinhamento sensível a zoom.** A camada de texto depende de `--total-scale-factor` e do `userUnit`. Mudanças de zoom do browser ou de rotação devem ser testadas de novo na #29.
- **Selecção de texto em PDFs sem camada.** Um PDF digitalizado não tem texto seleccionável; a #29 tem de usar o fallback de notas de página (`PLANO.md` §8, risco 2).
- **Versão da dependência.** A versão está declarada como `^6.5.438` no `package.json`; qualquer actualização da API de `render` ou `TextLayer` deve ser revista com o protótipo.

## Alternativas consideradas

- **Renderizar no servidor (imagens por página).** Descartado: perde a selecção de texto, que é um critério do M1, e gera mais tráfego para cada página.
- **Visualizador nativo do browser (`<embed>`/`<iframe>` com PDF).** Descartado: dá pouco controlo sobre a camada de texto, a interface e o alinhamento com os controlos do leitor. Não foi testado em browsers móveis.
- **Biblioteca de PDF alternativa (pdf-lib, pdfium em WASM).** Não avaliada. Fica como plano B se a #29 identificar limitações de licença, tamanho ou selecção de texto.

## Consequências para a #29

- O leitor MVP usa `usePdfPage`/`PdfPageViewer` como ponto de partida; a página de teste `Spike/PdfTest` e a rota `/spike/pdf/...` ficam limitadas a `local`/`testing`.
- O leitor final usa `leitor.pagina` (#26) e a rota de página do Ebook.
- O painel de medições existe no protótipo do spike, não no leitor MVP; deve ser reintroduzido ou usado a partir do spike. As medições iniciais de tempo/tamanho foram recolhidas; repetir e medir memória na #30, e prever o fallback sob pedido.
- A divisão de PDFs (#25) deve manter o texto e as dimensões por página, como já definido na `0001`.
- Testes em telemóvel real, incluindo gama baixa, passam a ser critério de aceitação de cada alteração ao leitor.
