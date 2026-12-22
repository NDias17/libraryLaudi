# Fixtures sintéticas de PDF

Estes ficheiros são **sintéticos**: não contêm dados reais, dados pessoais ou comprovativos. Foram criados para os spikes do M1 (issues #23 e #28) e podem ser reutilizados pela implementação do processamento (#25).

| Ficheiro | Páginas | Conteúdo | Serve para |
| --- | --- | --- | --- |
| `texto-simples.pdf` | 2 A4 | Texto seleccionável gerado com a fonte base Helvetica | Provar que a divisão mantém a camada de texto |
| `sem-texto.pdf` | 1 A4 | Texto desenhado como imagem JPEG, sem camada de texto | Provar o caso "digitalizado" e o fallback sem selecção de texto |
| `paginas-mistas.pdf` | 3 (A4, carta rotacionada, formato 400×700) | Texto seleccionável em páginas com dimensões e rotação diferentes | Provar que as dimensões têm de ser lidas página a página |

## Regenerar

```bash
php tests/Fixtures/pdf/generate.php
```

O gerador usa apenas PHP e a extensão GD (já exigida pela aplicação). Os PDFs são deliberadamente pequenos: o total dos três ficheiros é inferior a 100 KB.

## Medir as ferramentas

```bash
scripts/benchmark-pdf.sh tests/Fixtures/pdf/texto-simples.pdf /tmp/benchmark-pdf
```

O script precisa de `qpdf`, `gs`, `pdftotext`, `pdfinfo` e `magick` no `PATH` e compara qpdf, Ghostscript e ImageMagick. O FPDI é avaliado separadamente porque é uma biblioteca PHP, não um comando de sistema; os comandos e resultados estão no ADR `docs/adr/0001-processamento-pdf.md`.
