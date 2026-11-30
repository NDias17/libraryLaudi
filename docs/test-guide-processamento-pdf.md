# Guia de teste — processamento de PDF (issue #23)

Este guia permite a outro agente **verificar o trabalho feito na issue #23** sem precisar de reconstruir o contexto. O spike inicial está integrado em `dev` (PR #33); este PR #39 segue para `dev`.

**O que existe:** ADR `docs/adr/0001-processamento-pdf.md` (decisão: qpdf 12.4.2 + `pdfinfo`), três fixtures sintéticas em `tests/Fixtures/pdf/` e o script `scripts/benchmark-pdf.sh`.

**O que NÃO existe:** pipeline em fila, upload, rota de página ou leitor — isso é a issue #25 e seguintes. Não esperes funcionalidade de aplicação aqui; o "teste" é a validação da decisão e das fixtures.

## 1. Preparar o ambiente

Na raiz do repositório:

```bash
git switch docs/23-amostras-pdf
composer install --no-interaction
npm ci
```

Se aparecer `No application encryption key has been specified.` ao correr os testes:

```bash
php artisan key:generate   # altera apenas o .env local, que está ignorado pelo git
```

Ferramentas de sistema necessárias para o benchmark (fora do repositório, não entram no `composer.json`):

| Ferramenta | Versão de referência | Instalação sugerida |
| --- | --- | --- |
| `qpdf` | 12.4.2 | `sudo apt-get install qpdf` ou binário oficial: `curl -sSLo /tmp/qpdf.zip https://github.com/qpdf/qpdf/releases/download/v12.4.2/qpdf-12.4.2-bin-linux-x86_64.zip && unzip -q /tmp/qpdf.zip -d /tmp/qpdf-bin` e `export PATH=/tmp/qpdf-bin/bin:$PATH` |
| `pdftotext`, `pdfinfo` | Poppler 26.08.0 | `sudo apt-get install poppler-utils` |
| `gs` | Ghostscript 10.07.1 | `sudo apt-get install ghostscript` |
| `magick` | ImageMagick 7.1.2 | `sudo apt-get install imagemagick` |

PHP 8.5 com extensão GD é suficiente para gerar as fixtures.

## 2. Verificar as fixtures

```bash
php tests/Fixtures/pdf/generate.php
git status --short    # os PDFs regenerados não devem aparecer como modificados
```

Resultado esperado:

| Ficheiro | Páginas | `pdftotext` | Dimensões/rotação |
| --- | --- | --- | --- |
| `texto-simples.pdf` | 2 | texto nas duas páginas | A4, rotação 0 |
| `sem-texto.pdf` | 1 | saída vazia | A4, rotação 0 |
| `paginas-mistas.pdf` | 3 | texto nas três páginas | A4 rot 0; 792×612 rot 90; 400×700 rot 0 |

Comandos de verificação:

```bash
for f in tests/Fixtures/pdf/*.pdf; do qpdf --check "$f"; done
pdfinfo -f 1 -l 3 tests/Fixtures/pdf/paginas-mistas.pdf | grep -E '^Page +[0-9]+ (size|rot)'
pdftotext -layout tests/Fixtures/pdf/texto-simples.pdf -
pdftotext tests/Fixtures/pdf/sem-texto.pdf -    # tem de ficar vazio
pdftotext tests/Fixtures/pdf/paginas-mistas.pdf -
```

Os três ficheiros juntos ocupam menos de 100 KB e não contêm dados reais.

Também existe um PDF real em `docs/teste/Laudi Maison.pdf` (22 páginas A2, 37 MB, com texto em todas as páginas). Esse directório está no `.gitignore`: **nunca versionar o ficheiro**. Para repetir a validação com ele (uma repetição, por ser grande):

```bash
scripts/benchmark-pdf.sh 'docs/teste/Laudi Maison.pdf' /tmp/bench-real 1
```

O resultado está registado no ADR `0001`.

## 3. Correr o benchmark das ferramentas de comando

```bash
scripts/benchmark-pdf.sh tests/Fixtures/pdf/texto-simples.pdf /tmp/bench-texto
scripts/benchmark-pdf.sh tests/Fixtures/pdf/sem-texto.pdf /tmp/bench-sem-texto
scripts/benchmark-pdf.sh tests/Fixtures/pdf/paginas-mistas.pdf /tmp/bench-mistas
```

O script imprime, por ferramenta: páginas produzidas, tempo médio de 3 execuções, bytes totais e por página, e quantas páginas mantiveram o texto.

Valores de referência obtidos no ADR (o tempo varia entre máquinas — **o que importa é o texto e as dimensões**):

| Ferramenta | Texto (2 páginas) | Rotação da página rotacionada | Tempo / tamanho por página |
| --- | --- | --- | --- |
| qpdf | 2/2 preservado | preservada (792×612, rot 90) | ~30 ms, ~834 B |
| Ghostscript | 2/2 preservado | normalizada (612×792, rot 270) | ~1,2 s, ~2,9 KB |
| ImageMagick | 0/2 (perdido) | perdida, páginas rasterizadas | ~4,9 s, ~14 KB |

Se o resultado diferir nestes pontos qualitativos, a decisão do ADR tem de ser revista.

## 4. Reproduzir a avaliação do FPDI

O FPDI **não** está no `composer.json`; foi avaliado em `/tmp`. Para repetir:

```bash
REPO=$(pwd)   # raiz do repositório; usar caminhos relativos a ela
mkdir -p /tmp/fpdi-eval && cd /tmp/fpdi-eval
composer require setasign/fpdi setasign/fpdf
cat > split.php <<'PHP'
<?php
require __DIR__.'/vendor/autoload.php';
use setasign\Fpdi\Fpdi;
[, $input, $outputDir] = $argv;   // $argv[0] é o nome do script
@mkdir($outputDir, 0777, true);
$probe = new Fpdi();
$count = $probe->setSourceFile($input);
unset($probe);
for ($page = 1; $page <= $count; $page++) {
    $pdf = new Fpdi();
    $pdf->setSourceFile($input);
    $template = $pdf->importPage($page, '/MediaBox');
    $size = $pdf->getTemplateSize($template);
    $pdf->AddPage($size['width'] > $size['height'] ? 'L' : 'P', [$size['width'], $size['height']]);
    $pdf->useTemplate($template);
    $pdf->Output('F', $outputDir.'/page-'.$page.'.pdf');
}
PHP
php split.php "$REPO/tests/Fixtures/pdf/paginas-mistas.pdf" /tmp/fpdi-mistas
for p in /tmp/fpdi-mistas/page-*.pdf; do echo "$p"; pdfinfo "$p" | grep -E 'Page size|Page rot'; pdftotext "$p" -; done
```

Resultado esperado: texto preservado nas 3 páginas, mas a página rotacionada passa a 612×792 com rotação 0 (a rotação é perdida). Se aparecer `Unable to find PDF file header`, o erro está no `argv`: é preciso `[, $input, $outputDir]`, não `[$input, $outputDir]`.

## 5. Gates do repositório

```bash
composer validate --strict --no-interaction
composer audit
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G --no-progress
php artisan test                 # 42 testes, todos a passar
npm run lint
npm run format:check
npm run typecheck
npm run build
npm audit --audit-level=high
bash -n scripts/benchmark-pdf.sh
```

O `phpunit.xml` usa SQLite em memória, pelo que não é preciso MySQL para os testes locais. Todos os comandos acima passaram antes das correções de revisão; estas últimas alteraram apenas documentação.

## 6. Critérios de aceitação da issue #23

- [x] PDF de amostra identificado — existem **3 fixtures sintéticas** e **1 PDF real representativo validado** (22 páginas com texto). O projecto aceitou uma amostra representativa como suficiente para o M1; outros tipos, se aparecerem, são testados sem alterar o pipeline.
- [x] Presença/ausência de camada de texto registada — ADR e `README` das fixtures.
- [x] Comparação cobre qpdf, FPDI, Ghostscript e ImageMagick — ADR + secções 3 e 4 deste guia.
- [x] Decisão escrita com justificação e alternativa — ADR `0001`.
- [x] Fixtures pequenas e sem dados reais — `tests/Fixtures/pdf/`.

## 7. Pendências e fecho

1. Se aparecerem outros tipos de design da Laura, repetir os comandos das secções 2 e 3 com os novos ficheiros. **Não versionar os PDFs reais** (`docs/teste/` está no `.gitignore`); registar apenas resultados agregados no ADR.
2. Se os próximos PDFs reais não tiverem camada de texto, confirmar o fallback de notas de página e actualizar o ADR; a #23 já pode ser fechada com a amostra representativa actual.
3. Este PR **#39** segue para `dev`; o #33 já está integrado. Quem abriu o PR não faz o merge — a revisão é de `@Marcilio11-du`, `@NDias17` e `@cleidyDev`, conforme o `CODEOWNERS`.
4. O ADR `0002` fica reservado para a decisão do PDF.js da issue #28.

## 8. Problemas conhecidos

- **Tempos inconsistentes:** o benchmark usa apenas 3 repetições e máquinas diferentes dão valores diferentes; comparar texto/dimensões, não milissegundos absolutos.
- **ImageMagick bloqueado por policy:** se `magick` recusar ler PDF, usar o Ghostscript para essa medição e registar a limitação.
- **Numeração das páginas:** o ImageMagick começa em 0 e o qpdf preenche com zeros em documentos com 10+ páginas (`page-01.pdf`); o script já normaliza ambos os casos antes de comparar o texto.
- **`qpdf: command not found`:** o binário foi descarregado para `/tmp/qpdf-bin/bin`; ajustar o `PATH` como na secção 1.
- **Fecho da #35:** como o ramo por omissão é `prod` e este PR vai para `dev`, o GitHub não fecha a issue por palavra-chave; a #35 tem de ser fechada manualmente após o merge. Quem abre o PR não faz o merge.
