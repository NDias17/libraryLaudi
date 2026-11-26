# 0001. Processamento de PDF: divisão em páginas

- **Estado:** Proposta (em revisão no PR #33; validação pendente com os PDFs reais na issue #35)
- **Data:** 2026-11-26
- **Marco:** M1 · Leitor (teste de risco + MVP)
- **Issue:** #23 (relacionada) · #35 (validação com PDFs reais) · bloqueia a #25

## Contexto

O leitor não pode receber o PDF inteiro: o servidor divide-o em páginas guardadas em armazenamento privado e cada página é servida por uma rota que valida o acesso (`PLANO.md` §3.4 e §5.2). A divisão tem de preservar a camada de texto — dela depende a selecção de texto e as notas flutuantes — e registar as dimensões de cada página, porque os três tipos de design da Laura podem ter tamanhos diferentes.

A ferramenta condiciona o desenho da tarefa em fila da #25, o tamanho das páginas servidas e o trabalho de validação em telemóvel da #30. O `PLANO.md` marca esta decisão como "a decidir no teste do M1".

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

O protocolo está em `scripts/benchmark-pdf.sh`: cada ferramenta divide o PDF, mede-se o tempo em três execuções, soma-se o tamanho dos ficheiros de saída e compara-se o resultado de `pdftotext` de cada página com o da página original. As dimensões/rotação são lidas com `pdfinfo`.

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

## Decisão

**Usar qpdf 12.4.2 para dividir os PDFs em páginas e `pdfinfo` para ler largura, altura e rotação de cada página.**

Justificação: é a única opção que preserva integralmente texto, dimensões e rotação, é a mais rápida e produz as páginas mais pequenas. É um comando com argumentos explícitos, fácil de invocar de uma tarefa em fila com `Symfony Process` (sem `shell_exec`) e com saída verificável com `qpdf --check`. A licença é Apache-2.0 e o projecto está activo.

**Alternativas:**

- **FPDI** se a hospedagem não permitir, ao fim e ao cabo, instalar o binário. Mantém o texto, mas exige um mapeamento explícito da rotação e duas dependências Composer; fica como plano B.
- **Ghostscript** como ferramenta de recuperação para PDFs que o qpdf rejeitar, aceitando a normalização da rotação.
- **ImageMagick** apenas para miniaturas/capas; nunca para páginas servidas ao leitor.

## Consequências para a #25

- A imagem de produção e o Docker Compose têm de instalar o pacote `qpdf` (e `poppler-utils` para `pdfinfo`); os requisitos de hospedagem do `PLANO.md` §5.2 já previam execução de comandos.
- A tarefa em fila deve verificar o PDF com `qpdf --check` antes de dividir, guardar `width`, `height` e `rotate` por página e marcar falha sem deixar o Ebook num estado inconsistente.
- Testes de sucesso, falha e repetição usam as fixtures sintéticas; os PDFs reais não são versionados.

## Riscos e pendências

- **Os PDFs reais da Laura ainda não chegaram** (dependência externa da issue #23). Não foi possível confirmar neles a camada de texto nem os três tipos de design; o pedido foi registado como comentário na issue. O critério "2–3 PDFs de amostra identificados" fica **pendente** até à chegada dos ficheiros e à repetição deste benchmark.
- Se os PDFs reais forem só imagens, não há selecção de texto: o leitor tem de usar o fallback de notas de página (`PLANO.md` §8, risco 2).
- A decisão será reavaliada se os PDFs reais usarem funcionalidades que o qpdf 12.4.2 não consiga processar; nesse caso entra a alternativa Ghostscript.
- O ADR `0002` fica reservado para a decisão do leitor PDF.js da issue #28.
