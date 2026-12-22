# 0001. Processamento de PDF: divisão em páginas

- **Estado:** Aceite — validado com um PDF real representativo; se aparecerem outros tipos, são testados sem alterar o pipeline
- **Data:** 2026-11-26
- **Marco:** M1 · Leitor (teste de risco + MVP)
- **Issue:** #23 (relacionada) · #35 (validação com PDFs reais) · bloqueia a #25

## Contexto

O leitor não pode receber o PDF inteiro: o servidor divide-o em páginas guardadas em armazenamento privado e cada página é servida por uma rota que valida o acesso (`PLANO.md` §3.4 e §5.2). A divisão tem de preservar a camada de texto — dela depende a selecção de texto e as notas flutuantes — e registar as dimensões de cada página, porque os três tipos de design da Laura podem ter tamanhos diferentes.

A ferramenta condiciona o desenho da tarefa em fila da #25, o tamanho das páginas servidas e o trabalho de validação em telemóvel da #30. A decisão está registada no `PLANO.md` (secções 3.4 e 5.2) como "Decidido no ADR 0001".

## Pergunta

Qual ferramenta usar para dividir um PDF em páginas e obter as dimensões de cada uma, mantendo a camada de texto e sendo operável na hospedagem prevista?

## Critérios

1. Preservar o texto seleccionável página a página.
2. Preservar dimensões e rotação lidas página a página.
3. Tempo de processamento e tamanho por página (páginas pesadas atrasam a leitura em redes lentas).
4. Operação simples em fila, sem dependências difíceis de instalar.
5. Licença e manutenção verificáveis (`docs/quality.md`, secção "Dependências novas" — verificação feita no directório temporário).

## Metodologia

Foram usadas três **fixtures sintéticas** em `tests/Fixtures/pdf/` (sem dados reais), criadas por `tests/Fixtures/pdf/generate.php`:

| Fixture | Páginas | Característica |
| --- | --- | --- |
| `texto-simples.pdf` | 2 A4 | texto seleccionável |
| `sem-texto.pdf` | 1 A4 | texto desenhado como imagem, sem camada de texto |
| `paginas-mistas.pdf` | 3 | A4, carta com rotação 90°, formato 400×700 |

O protocolo está em `scripts/benchmark-pdf.sh`: cada ferramenta divide o PDF, mede-se o tempo em três execuções, soma-se o tamanho dos ficheiros de saída e compara-se o resultado de `pdftotext` de cada página com o da página original. As dimensões/rotação são lidas com `pdfinfo`. O script normaliza a numeração zero padded do qpdf (`page-01.pdf` → `page-1.pdf`) para documentos com 10 ou mais páginas.

Posteriormente foi validado um **PDF real** da Laura, `docs/teste/Laudi Maison.pdf` (37.330.985 bytes, 22 páginas A2, rotação 0, criado com Canva). O ficheiro **não é versionado** — `docs/teste/` está no `.gitignore`. Por ser um ficheiro grande, o benchmark real correu com uma repetição, em vez de três.

Ambiente: PHP 8.5.13, qpdf 12.4.2 (binário oficial Linux x86_64), FPDI 2.6.10 com FPDF 1.9.0 (instalados em directório temporário, **sem alterar o `composer.json`**), Ghostscript 10.07.1, ImageMagick 7.1.2-35 e Poppler 26.08.0.

Comandos avaliados:

```bash
qpdf --split-pages=1 entrada.pdf saida/page-%d.pdf
gs -q -dNOPAUSE -dBATCH -sDEVICE=pdfwrite -dFirstPage=N -dLastPage=N \
   -sOutputFile=saida/page-N.pdf entrada.pdf
magick -density 150 entrada.pdf saida/page-%d.png && magick saida/page-N.png saida/page-N.pdf
# FPDI: setSourceFile() → importPage() → getTemplateSize() → AddPage() → useTemplate() → Output()
```

## Resultados

Tempo e tamanho medidos em `texto-simples.pdf` (2 páginas A4 com texto), média de três execuções:

| Ferramenta | Tempo médio | Bytes/página | Texto preservado | Dimensões/rotação |
| --- | --- | --- | --- | --- |
| **qpdf** | 30 ms | 834 | 2/2 | idênticas às do original, incluindo `rotate 90` |
| FPDI | ~800 ms (248–1863 ms) | 1286 | 2/2 | `rotate 90` perdido: 792×612 → 612×792, `rotate 0` |
| Ghostscript (`pdfwrite`) | 1178 ms | 2917 | 2/2 | rotação normalizada: 612×792, `rotate 270` |
| ImageMagick (via Ghostscript) | 4911 ms | 13990 | 0/2 | `rotate 90` perdido; páginas rasterizadas |

Resultados nas outras fixtures:

| Fixture | Ferramenta | Tempo | Tamanho total | Texto |
| --- | --- | --- | --- | --- |
| `sem-texto.pdf` | qpdf / GS / ImageMagick / FPDI | 51 / 551 / 3677 / 824 ms | 50 / 52 / 114 / 50 KB | nenhum no original e nenhum na saída (confirmado o caso "digitalizado") |
| `paginas-mistas.pdf` | qpdf / GS / ImageMagick / FPDI | 48 / 1849 / 5887 / 309 ms | 2,3 / 8,8 / 27,0 / 3,6 KB | 3/3 / 3/3 / 0/3 / 3/3 |

Notas sobre os números:

- O tempo do FPDI inclui o arranque do PHP e a primeira execução é um outlier; as três execuções em `paginas-mistas.pdf` não foram repetidas.
- O Ghostscript preserva o texto, mas reescreve os objectos e normaliza a rotação; o ImageMagick converte cada página em imagem e depois em PDF, pelo que **destrói a camada de texto** — não serve para as páginas do leitor.
- O FPDI preserva o texto, mas não transporta a rotação da página e exige duas dependências PHP (FPDI + FPDF, ambas MIT, mantidas em 2026).

### Validação com o PDF real

`qpdf --check` não encontrou erros de sintaxe nem de fluxos no original. Todas as 22 páginas são A2 (1190,25 × 1683,75 pts), com rotação 0, e **todas têm texto seleccionável** (104–952 caracteres por página após remover espaços).

| Ferramenta | Tempo (1 execução) | Tamanho total / por página | Texto | Observações |
| --- | --- | --- | --- | --- |
| **qpdf** | 2783 ms | 37.176.051 B (~1,69 MB/pág.) | 22/22 | fidelidade pixel a pixel (RMSE 0 na página 1); dimensões idênticas |
| FPDI | 1177 ms | 37.175.193 B (~1,69 MB/pág.) | 22/22 | medição directa (fora do script); mesma geometria; exige FPDF |
| Ghostscript (`pdfwrite`) | 13776 ms | 7.394.843 B (~336 KB/pág.) | 22/22 | recomprime imagens (RMSE ~0,021); avisos de outlines inválidos |
| ImageMagick | 280527 ms | 34.547.487 B (~1,57 MB/pág.) | 0/22 | páginas rasterizadas; avisos de analyse XML; inviável |

Os tempos de qpdf, Ghostscript e ImageMagick vêm de `scripts/benchmark-pdf.sh` com uma repetição; o cronómetro envolve apenas a divisão das páginas, não a limpeza nem a verificação de texto. O tempo do FPDI foi medido directamente com o mesmo script PHP das fixtures (o benchmark de comandos não o cobre).

O total das páginas divididas com qpdf é praticamente igual ao do original (37,2 MB vs 37,3 MB): não há duplicação de recursos, o tamanho por página é inerente às imagens A2 do PDF de origem. O Ghostscript consegue páginas cerca de 5× mais pequenas porque recomprime as imagens, com uma diferença visual pequena mas mensurável.

## Decisão

**Usar qpdf 12.4.2 para dividir os PDFs em páginas e `pdfinfo` para ler largura, altura e rotação de cada página.** Decisão mantida após a validação com o PDF real.

Justificação: preserva integralmente texto (22/22), dimensões e rotação, com fidelidade pixel a pixel, e é a opção mais rápida (2783 ms vs 13776 ms do Ghostscript nas 22 páginas). É um comando com argumentos explícitos, fácil de invocar de uma tarefa em fila com `Symfony Process` (sem `shell_exec`) e com saída verificável com `qpdf --check`. A licença é Apache-2.0 e o projecto está activo. Nas fixtures sintéticas o qpdf produziu também as páginas mais pequenas; no PDF real o Ghostscript produz páginas mais pequenas por recompressão de imagens — ver a alternativa abaixo.

**Alternativas:**

- **Ghostscript** como optimização de entrega se o tamanho das páginas se revelar problema na validação em telemóvel (#30): preservou o texto no PDF real e reduziu o tamanho por página cerca de 5×, mas reescreve os conteúdos, normaliza a rotação e emitiu avisos de outlines. Uma mudança tem de repetir o benchmark e a comparação visual.
- **FPDI** se a hospedagem não permitir, ao fim e ao cabo, instalar o binário. Mantém o texto e, no PDF real, a geometria; fica como plano B, com o custo de duas dependências Composer.
- **ImageMagick** apenas para miniaturas/capas; nunca para páginas servidas ao leitor (destrói a camada de texto).

## Consequências para a #25

- A imagem de produção e o Docker Compose têm de instalar o pacote `qpdf` (e `poppler-utils` para `pdfinfo`); os requisitos de hospedagem do `PLANO.md` §5.2 já previam execução de comandos.
- A tarefa em fila verifica o PDF com `qpdf --check --warning-exit-0` antes de dividir. PDFs com **erros** continuam a falhar; PDFs que só produzem **avisos** são aceites, porque o qpdf consegue dividi-los.
- Cada página guarda `width`, `height` e `rotation`. A rotação é normalizada para 0–359 (o `/Rotate` do PDF admite negativos e a coluna é `unsignedSmallInteger`).
- Uma falha de processamento não deixa o Ebook num estado inconsistente. Um Ebook já `publicado` com páginas válidas mantém esse estado durante o reprocessamento: as páginas antigas continuam a ser servidas até o novo conjunto estar gravado e a transacção confirmada.
- Testes de sucesso, falha e repetição usam as fixtures sintéticas; os PDFs reais não são versionados (`docs/teste/` está no `.gitignore`).

## Riscos e pendências

- Foi validado **um PDF real representativo** da Laura, com texto seleccionável em todas as páginas. O projecto aceitou essa amostra como suficiente para o M1; se aparecerem os restantes tipos de design, são testados com o mesmo protocolo sem alterar o pipeline.
- O tamanho médio de ~1,7 MB por página do PDF real pode penalizar redes lentas. A decisão mantém-se, mas a #30 deve medir a página seguinte em telemóvel; se for lenta, avaliar a alternativa Ghostscript antes de alterar o pipeline.
- Se os próximos PDFs reais forem só imagens, não há selecção de texto: o leitor tem de usar o fallback de notas de página (`PLANO.md` §8, risco 2).
- A decisão será reavaliada se um PDF real usar funcionalidades que o qpdf 12.4.2 não consiga processar; nesse caso entra a alternativa Ghostscript.
- O ADR `0002` fica reservado para a decisão do leitor PDF.js da issue #28.
