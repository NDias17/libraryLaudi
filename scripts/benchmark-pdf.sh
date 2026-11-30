#!/usr/bin/env bash
# Compara qpdf, Ghostscript e ImageMagick na divisão de um PDF em páginas.
#
# Uso: scripts/benchmark-pdf.sh PDF_ENTRADA DIRETORIO_SAIDA [REPETICOES]
#
# Requer no PATH: qpdf, gs, pdftotext, pdfinfo e magick (ImageMagick).
# Não é usado pelo CI: os números ficam registados em docs/adr/0001-processamento-pdf.md.

set -euo pipefail

if [ "$#" -lt 2 ]; then
    echo "Uso: $0 PDF_ENTRADA DIRETORIO_SAIDA [REPETICOES]" >&2
    exit 2
fi

input="$1"
output="$2"
repetitions="${3:-3}"

for tool in qpdf gs pdftotext pdfinfo magick; do
    if ! command -v "$tool" >/dev/null 2>&1; then
        echo "Falta a ferramenta ${tool} no PATH." >&2
        exit 2
    fi
done

if [ ! -f "$input" ]; then
    echo "Ficheiro não encontrado: ${input}" >&2
    exit 2
fi

case "$output" in
    ''|'/'|'.') echo "Escolhe um directório de saída seguro." >&2; exit 2 ;;
esac

mkdir -p "$output"
pages=$(pdfinfo "$input" | awk '/^Pages:/ {print $2}')

echo "Entrada: ${input}"
echo "Páginas: ${pages}"
echo "Dimensões originais:"
pdfinfo -f 1 -l "$pages" "$input" | grep -E '^Page +[0-9]+ (size|rot)' || true
echo

split_qpdf() {
    local file number target
    qpdf --split-pages=1 "$input" "$output/qpdf/page-%d.pdf"

    # Com 10 ou mais páginas o qpdf escreve page-01.pdf, page-02.pdf, etc.
    # Normaliza para page-1.pdf para que a comparação de texto funcione.
    for file in "$output"/qpdf/page-*.pdf; do
        [[ -e "$file" ]] || continue
        number=${file##*/page-}
        number=${number%.pdf}
        target=$(printf '%s/page-%d.pdf' "$output/qpdf" "$((10#$number))")
        if [[ "$file" != "$target" ]]; then
            mv "$file" "$target"
        fi
    done
}

split_ghostscript() {
    local page
    mkdir -p "$output/gs"
    for ((page = 1; page <= pages; page++)); do
        gs -q -dNOPAUSE -dBATCH -sDEVICE=pdfwrite \
            -dFirstPage="$page" -dLastPage="$page" \
            -sOutputFile="$output/gs/page-${page}.pdf" "$input"
    done
}

split_imagick() {
    local png pdf
    mkdir -p "$output/imagick"
    magick -density 150 "$input" "$output/imagick/page-%d.png"
    for png in "$output"/imagick/page-*.png; do
        pdf="${png%.png}.pdf"
        magick "$png" "$pdf"
    done
}

timed() {
    local start end
    start=$(date +%s%N)
    "$@"
    end=$(date +%s%N)
    echo $(((end - start) / 1000000))
}

for tool in qpdf gs imagick; do
    rm -rf "${output}/${tool}"
    mkdir -p "${output}/${tool}"

    total_ms=0
    for ((run = 1; run <= repetitions; run++)); do
        rm -f "${output}/${tool}"/* 2>/dev/null || true
        case "$tool" in
            qpdf) elapsed=$(timed split_qpdf) ;;
            gs) elapsed=$(timed split_ghostscript) ;;
            imagick) elapsed=$(timed split_imagick) ;;
        esac
        total_ms=$((total_ms + elapsed))
    done
    mean_ms=$((total_ms / repetitions))

    produced=$(find "$output/$tool" -maxdepth 1 -type f -name 'page-*.pdf' | wc -l | tr -d ' ')
    bytes=$(du -cb "$output"/"$tool"/page-*.pdf 2>/dev/null | tail -1 | awk '{print $1}')
    bytes=${bytes:-0}

    with_text=0
    without_text=0
    lost_text=0
    for ((page = 1; page <= pages; page++)); do
        original=$(pdftotext -f "$page" -l "$page" "$input" - 2>/dev/null | tr -d '[:space:]')
        # O ImageMagick numera as páginas a partir de 0; qpdf e Ghostscript a partir de 1.
        index=$page
        if [ "$tool" = "imagick" ]; then
            index=$((page - 1))
        fi
        split_file=$(printf '%s/%s/page-%d.pdf' "$output" "$tool" "$index")
        result=''
        if [ -f "$split_file" ]; then
            result=$(pdftotext "$split_file" - 2>/dev/null | tr -d '[:space:]')
        fi
        if [ -n "$original" ]; then
            if [ -n "$result" ] && [ "$original" = "$result" ]; then
                with_text=$((with_text + 1))
            else
                lost_text=$((lost_text + 1))
            fi
        else
            without_text=$((without_text + 1))
        fi
    done

    echo "${tool}: paginas=${produced}/${pages} tempo_medio_ms=${mean_ms} bytes=${bytes} bytes_por_pagina=$((bytes / pages)) texto_preservado=${with_text}/${pages} sem_texto_original=${without_text} texto_perdido=${lost_text}"
done
