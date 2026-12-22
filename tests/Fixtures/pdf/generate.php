<?php

declare(strict_types=1);

/**
 * Gera as fixtures sintéticas de PDF usadas nos spikes do M1 (issues #23 e #28).
 *
 * Uso: php tests/Fixtures/pdf/generate.php
 *
 * Não usa dados reais nem dependências externas (excepto a extensão GD, já
 * exigida pela aplicação). Os ficheiros são pequenos e destinados a provar
 * três situações: texto seleccionável, páginas só com imagem e páginas com
 * dimensões/rotação diferentes.
 */

/** @param array<string, mixed> $page */
function pdfObject(array $page, int $pageId, int $contentId, int $extraId): array
{
    $objects = [];
    $resources = [];
    $width = (float) $page['width'];
    $height = (float) $page['height'];

    if ($page['kind'] === 'text') {
        $fontId = $extraId;
        $objects[$fontId] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $resources[] = "/Font << /F1 {$fontId} 0 R >>";

        $stream = "BT\n/F1 14 Tf\n";
        $y = $height - 60.0;
        foreach ((array) $page['lines'] as $line) {
            $stream .= "1 0 0 1 40 {$y} Tm\n(".pdfEscape((string) $line).") Tj\n";
            $y -= 24.0;
        }
        $stream .= "ET\n";
    } else {
        $imageId = $extraId;
        $objects[$imageId] = pdfImageObject($width, $height, (string) $page['label']);
        $resources[] = "/XObject << /Im0 {$imageId} 0 R >>";
        $stream = "q\n{$width} 0 0 {$height} 0 0 cm\n/Im0 Do\nQ\n";
    }

    $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream";
    $objects[$pageId] = sprintf(
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << %s >> /Contents %d 0 R /Rotate %d >>',
        pdfNumber($width),
        pdfNumber($height),
        implode(' ', $resources),
        $contentId,
        (int) $page['rotate'],
    );

    return $objects;
}

function pdfEscape(string $value): string
{
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
}

function pdfNumber(float $value): string
{
    return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
}

function pdfImageObject(float $width, float $height, string $label): string
{
    $imageWidth = 420;
    $imageHeight = 594;
    $image = imagecreatetruecolor($imageWidth, $imageHeight);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    $ink = imagecolorallocate($image, 20, 20, 20);
    imagestring($image, 5, 30, 40, 'LAUDI MAISON - FIXTURE', $ink);
    imagestring($image, 4, 30, 80, $label, $ink);
    imagestring($image, 4, 30, 110, 'Sem camada de texto (imagem)', $ink);
    for ($y = 150; $y < $imageHeight - 40; $y += 22) {
        imagestring($image, 3, 30, $y, 'Linha rasterizada sem texto seleccionavel', $ink);
    }

    ob_start();
    imagejpeg($image, null, 70);
    $jpeg = (string) ob_get_clean();
    imagedestroy($image);

    return sprintf(
        "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
        $imageWidth,
        $imageHeight,
        strlen($jpeg),
        $jpeg,
    );
}

/** @param list<array<string, mixed>> $pages */
function buildPdf(array $pages): string
{
    $objects = [];
    $pageIds = [];
    $nextId = 3;

    foreach ($pages as $page) {
        $pageId = $nextId++;
        $contentId = $nextId++;
        $extraId = $nextId++;
        foreach (pdfObject($page, $pageId, $contentId, $extraId) as $id => $body) {
            $objects[$id] = $body;
        }
        $pageIds[] = $pageId;
    }

    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[2] = sprintf(
        '<< /Type /Pages /Kids [%s] /Count %d >>',
        implode(' ', array_map(static fn (int $id): string => "{$id} 0 R", $pageIds)),
        count($pageIds),
    );
    ksort($objects);

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $id => $body) {
        $offsets[$id] = strlen($pdf);
        $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $size = max(array_keys($objects)) + 1;
    $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";
    for ($id = 1; $id < $size; $id++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
    }
    $pdf .= "trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

    return $pdf;
}

$directory = __DIR__;

$fixtures = [
    'texto-simples.pdf' => [
        ['kind' => 'text', 'width' => 595.28, 'height' => 841.89, 'rotate' => 0, 'lines' => [
            'Laudi Maison - fixture sintetica - pagina 1',
            'Texto seleccionavel para testar a camada de texto.',
            'Sem dados reais. Sem dados pessoais.',
        ]],
        ['kind' => 'text', 'width' => 595.28, 'height' => 841.89, 'rotate' => 0, 'lines' => [
            'Laudi Maison - fixture sintetica - pagina 2',
            'Segunda pagina com texto seleccionavel.',
        ]],
    ],
    'sem-texto.pdf' => [
        ['kind' => 'image', 'width' => 595.28, 'height' => 841.89, 'rotate' => 0, 'label' => 'Pagina digitalizada'],
    ],
    'paginas-mistas.pdf' => [
        ['kind' => 'text', 'width' => 595.28, 'height' => 841.89, 'rotate' => 0, 'lines' => [
            'Pagina A4 retrato - medidas e texto.',
        ]],
        ['kind' => 'text', 'width' => 792, 'height' => 612, 'rotate' => 90, 'lines' => [
            'Pagina carta paisagem com rotacao 90.',
        ]],
        ['kind' => 'text', 'width' => 400, 'height' => 700, 'rotate' => 0, 'lines' => [
            'Pagina com formato customizado.',
        ]],
    ],
];

foreach ($fixtures as $filename => $pages) {
    file_put_contents($directory.'/'.$filename, buildPdf($pages));
    echo "gerado {$filename}\n";
}
