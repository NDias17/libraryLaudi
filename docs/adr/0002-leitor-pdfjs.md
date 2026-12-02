# 0002. Leitor de PDF no telemóvel com PDF.js

- **Estado:** Aceite para o spike; validação funcional, tempos e memória medidos no Redmi 14C. Validação do leitor móvel concluída na #30, registada em [`docs/m1-validation.md`](../m1-validation.md). Páginas reais do pipeline da #25 continuam pendentes.
- **Data:** 2026-11-30
- **Actualizado:** 2026-12-02
- **Marco:** M1 · Leitor (teste de risco + MVP)
- **Issue:** #28 (spike) · relacionada com #26 (servir páginas), #27 (desenho do leitor) e #29 (leitor MVP, concluída) · tempos e memória recolhidos; validação móvel da #30 concluída (PR #51); páginas reais da #25 pendentes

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
- Painel de medições: tempo de documento, de obtenção da página, de render, de camada de texto e tamanho dos recursos transferidos. O painel **não** mede memória; a memória foi medida por fora, com `adb` e o Chrome DevTools Protocol (ver Resultados).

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
| PDF transferido | 36 456,0 KiB |
| Worker PDF.js | 1 242,1 KiB |

Notas:

- É **uma única execução**, não uma mediana; não foram registadas repetições nem dispersão.
- O PDF transferido corresponde ao ficheiro completo de 37 330 985 bytes (36 456,0 KiB); o worker corresponde a 1 271 915 bytes (1 242,1 KiB). O painel rotula estes valores como KB; a unidade real é KiB (1 KiB = 1 024 bytes).
- O tempo de documento (6 113 ms) inclui a transferência e o parse do PDF completo de 22 páginas; a renderização (3 128 ms) é a fase mais lenta a seguir. Estes valores são de **stress**, não de uma página isolada do pipeline da #25.

### Memória no Redmi 14C

Medição automatizada por USB, no mesmo dispositivo, sobre a página pesada do PDF de teste (37 MB, 1190 × 1684 pt, servida como página 1).

Método:

- **PSS de processos:** `adb shell dumpsys meminfo`, somando os processos `com.android.chrome` da secção "Total PSS by process". É a memória proporcional dos processos do browser, não a memória total do telemóvel.
- **Chrome DevTools Protocol** (`adb forward` para a porta 9222): navegação programática, `HeapProfiler.collectGarbage` antes de cada leitura, `Performance.getMetrics` (heap JS, nós, documentos) e dimensão do canvas.
- Protocolo por repetição: `about:blank` → página 1 → 15 s → mais 10 s → `about:blank`. Cinco repetições seguidas, na mesma sessão do Chrome, com os 15 separadores de fundo do utilizador abertos.

| Repetição | A0 antes | A1 após render | A2 +10 s | A3 após sair | Δ A1−A0 | Heap da página | Canvas |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| 1 | 427,2 MB | 552,4 MB | 543,5 MB | 535,9 MB | +125,2 MB | 2,6 MB | 2,3 MB |
| 2 | 536,2 MB | 651,2 MB | 611,8 MB | 603,4 MB | +115,0 MB | 4,7 MB | 2,3 MB |
| 3 | 592,5 MB | 693,3 MB | 680,3 MB | 664,2 MB | +100,8 MB | 6,7 MB | 2,3 MB |
| 4 | 665,4 MB | 547,4 MB | 536,9 MB | 526,6 MB | −118,0 MB | 2,6 MB | 2,3 MB |
| 5 | 524,9 MB | 632,8 MB | 587,2 MB | 563,8 MB | +107,9 MB | 4,6 MB | 2,3 MB |
| **Mediana** | 536,2 MB | 632,8 MB | 587,2 MB | 563,8 MB | +107,9 MB | 4,6 MB | 2,3 MB |

Leitura dos resultados:

- **Custo incremental da página pesada:** quatro das cinco repetições acrescentaram entre **+100,8 e +125,2 MB** de PSS (mediana dessas quatro: +111,5 MB). A repetição 4 é um outlier: o Chrome libertou ~118 MB que tinha acumulado, e o valor deixa de ser comparável.
- **Pico:** 693,3 MB de PSS do Chrome. **RAM livre mínima:** 501 MB de 3 646 MB (4 GB nominais).
- **Acumulação entre navegações:** o PSS de base subiu 427,2 → 536,2 → 592,5 → 665,4 MB ao longo das repetições. O Chrome não devolveu memória ao sair da página; só a libertou mais tarde. Os valores absolutos misturam o custo do leitor com essa acumulação — o delta por repetição é a medida comparável.
- **Heap da página vs memória real:** 2,6–6,9 MB de heap e 2,3 MB de canvas. Os bytes do PDF e o parse ficam no worker do PDF.js, fora do heap da página. O heap da página subestima grosseiramente o custo; para dimensionar o cache conta o PSS.
- **Canvas:** 2,3 MB a 720 px de largura (densidade 256). Num ecrã maior ou com DPR mais alto, o canvas cresce proporcionalmente.

Limitações do método:

- Os 15 separadores de fundo inflam o PSS absoluto. O delta reduz esse efeito, mas não o elimina.
- As repetições correram numa sessão já aquecida, não em arranques independentes.
- PSS não inclui memória de GPU nem é a memória total do dispositivo.
- O heap do worker do PDF.js não foi lido separadamente.

Verificações feitas no código (não no telemóvel):

- Tamanhos de build do PDF.js: `pdf.worker.min.mjs` 1 271 915 bytes; `pdf.min.mjs` 474 284 bytes (ficheiros do pacote; tamanho no build do worker: 1 271,91 kB).
- Tamanho do PDF de teste servido pela #26: 37 330 985 bytes.
- `npm run typecheck` e `npm run lint` sem erros; `npm run build` concluído.
- Teste de feature da rota do spike: Ebook publicado com página → 200 com componente `Spike/PdfTest`; Ebook não publicado → 404; página inexistente → 404.

Não foi medido nesta issue:

- Repetições dos tempos de carregamento e render; a tabela de tempos é de uma única execução.
- Comportamento em dispositivos ainda mais fracos que o Redmi 14C.
- Comportamento com PDFs reais de 2–3 tipos de design (#35) e com páginas divididas pelo pipeline da #25 em condições reais.
- Heap do worker do PDF.js e memória de GPU em separado; a memória foi medida por PSS.

## Decisão

**Usar PDF.js 6 (`pdfjs-dist`) no leitor, com canvas para a imagem da página e camada de texto `TextLayer` alinhada por CSS ao canvas.**

Justificação:

- Os resultados relatados no Redmi 14C cobrem os critérios visuais e de interacção: renderização, selecção por toque, alinhamento e rotação.
- A API da versão 6 (`getDocument({ url })`, `render` com `canvas` e `TextLayer` com `textContentSource`) é a que o protótipo usa e compila com TypeScript.
- O PDF.js mantém o worker fora da thread principal e cancela renders e camadas de texto obsoletos, o que se alinha com o cancelamento de navegação no leitor.

### Estratégia inicial de pré-carregamento

**A primeira versão do leitor pré-carrega a página seguinte em segundo plano, nas duas vistas, como definido no design da #27 (PR #37). O spike não implementa o pré-carregamento; a implementação fica na #29.**

Justificação:

1. O design aprovado da #27 (PR #37) especifica o pré-carregamento da página seguinte na vista página a página (§5.1) e o pré-carregamento da seguinte na vista contínua (§5.2). O ADR não contradiz o design que a #29 implementou.
2. O endpoint da #26 responde com `Cache-Control: private, no-store`. Um `<link rel="prefetch">` ou um `fetch` deixado ao cache do browser não seria reutilizado. O pré-carregamento tem de ser explícito: pedir a página N+1, guardar os bytes em memória (`ArrayBuffer`) e entregá-los ao PDF.js com `getDocument({ data })` quando o utilizador navegar. É uma cache da aplicação, não uma cache HTTP.
3. Cada página é um ficheiro separado (#25), pelo que pré-carregar uma página à frente tem um limite conhecido. Guardar uma página em memória é aceitável: a medição no Redmi 14C deu ~110 MB por página pesada de 36 MB (ver Resultados). Com páginas reais do pipeline da #25 o custo será menor. A #30 manteve o limite de cache em 3 páginas, sem aumentar o pré-carregamento (ver `docs/m1-validation.md`).
4. A autorização continua a ser decidida no servidor. Se a página N+1 não estiver disponível (403/404), o pré-carregamento falha em silêncio, mantém a página actual e não mostra erro; o utilizador só vê o erro se navegar para essa página.
5. O custo de memória foi medido no Redmi 14C (pico de ~693 MB de PSS, ~500 MB de RAM livre). Não foi medido em dispositivos mais fracos. A estratégia mantém-se, com fallback para carregamento sob pedido se a memória ou o tempo de render piorarem.

Regras aplicadas na #29:

- Pré-carregar N+1 só depois de a página N terminar o render, para não competir com a página visível.
- Pré-carregar apenas uma página à frente; na vista contínua, manter no máximo a página seguinte à última visível.
- Não pré-carregar quando `navigator.connection.saveData` estiver activo ou a ligação for `slow-2g`/`2g`.
- Cancelar o pedido e libertar o `ArrayBuffer` ao mudar de página, ao mudar de vista ou ao sair do leitor; chamar `page.cleanup()` e `document.destroy()`.
- Se o pré-carregamento falhar, não bloquear a página actual; tentar de novo apenas quando o utilizador navegar.
- Repetir as medições de tempo no Redmi 14C (a memória já foi medida) e testar num dispositivo mais fraco antes de considerar a estratégia fechada. A #30 repetiu os tempos em Wi-Fi e Fast 3G, com cache frio e quente; falta um dispositivo mais fraco.

## Riscos e pendências

- **Memória medida, mas com limitações de método.** As 5 repetições correram na mesma sessão do Chrome, com 15 separadores de fundo, e o PSS de base subiu de 427 para 665 MB ao longo das repetições: o Chrome não devolveu memória ao sair da página. Os valores absolutos misturam o custo do leitor com essa acumulação; o comparável é o delta por repetição (+100,8 a +125,2 MB em 4 de 5). A #30 não repetiu esta medição; continua a faltar uma medição com o Chrome limpo e com páginas reais da #25.
- **Gama baixa limitada ao dispositivo de referência.** O Redmi 14C (4 GB de RAM, Android 16, Chrome 158.0.8127.92) foi o único dispositivo usado; a validação funcional passou e há tempos, tamanhos e memória. Não foram testados dispositivos ainda mais fracos.
- **Cache guarda até 3 páginas.** `MAX_CACHED_PAGES = 3` em `pageCache.ts`, acima da regra de pré-carregar apenas uma página à frente. Com páginas de 36 MB seriam ~109 MB em buffers; com páginas reais da #25 será bastante menos. A #30 confirmou o limite em 3 (ver `docs/m1-validation.md`).
- **PDF de teste pesado.** O PDF de teste tem 37 MB com 22 páginas. Em produção, cada página é um ficheiro separado (#25). Os tempos actuais não representam esse cenário e não devem ser usados como referência.
- **Alinhamento sensível a zoom.** A camada de texto depende de `--total-scale-factor` e do `userUnit`. O zoom foi testado na #30 (2,5× e reposição); a rotação continua a ter de ser revista em cada alteração ao leitor.
- **Selecção de texto em PDFs sem camada.** Um PDF digitalizado não tem texto seleccionável; o leitor deve prever o fallback de notas de página (`PLANO.md` §8, risco 2).
- **Versão da dependência.** A versão está declarada como `^6.5.438` no `package.json`; qualquer actualização da API de `render` ou `TextLayer` deve ser revista com o protótipo.

## Alternativas consideradas

- **Renderizar no servidor (imagens por página).** Descartado: perde a selecção de texto, que é um critério do M1, e gera mais tráfego para cada página.
- **Visualizador nativo do browser (`<embed>`/`<iframe>` com PDF).** Descartado: dá pouco controlo sobre a camada de texto, a interface e o alinhamento com os controlos do leitor. Não foi testado em browsers móveis.
- **Biblioteca de PDF alternativa (pdf-lib, pdfium em WASM).** Não avaliada. Fica como plano B se a #29 identificar limitações de licença, tamanho ou selecção de texto.

## Consequências para o leitor

- O leitor MVP usa `usePdfPage`/`PdfPageViewer` como ponto de partida; a página de teste `Spike/PdfTest` e a rota `/spike/pdf/...` ficam limitadas a `local`/`testing`.
- O leitor final usa `leitor.pagina` (#26) e a rota de página do Ebook.
- O painel de medições existe no protótipo do spike, não no leitor MVP. Tempos/tamanhos (uma execução) e memória (5 repetições) estão recolhidos; os tempos foram repetidos na #30 e falta validar com páginas reais da #25. O fallback sob pedido continua previsto.
- A divisão de PDFs (#25) deve manter o texto e as dimensões por página, como já definido na `0001`.
- Testes em telemóvel real, incluindo gama baixa, passam a ser critério de aceitação de cada alteração ao leitor.
