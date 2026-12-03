<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;

final class PdfProcessor
{
    /**
     * Divide o PDF em páginas e devolve os metadados de cada uma.
     *
     * @return array<int, array{number: int, source: string, width: int, height: int, rotation: int}>
     */
    public function process(string $inputPath, string $outputDirectory): array
    {
        // `--warning-exit-0` mantém exit 0 quando o qpdf só encontra avisos;
        // PDFs com erros continuam a falhar com exit 2.
        $this->run(
            [$this->binary('qpdf_binary'), '--check', '--warning-exit-0', $inputPath],
            'O PDF não pôde ser lido. Verifica se está danificado ou protegido e volta a carregá-lo.',
        );

        $metadata = $this->pageMetadata($inputPath);
        $expectedPages = count($metadata);

        $this->ensureDirectory($outputDirectory);

        $this->run([
            $this->binary('qpdf_binary'),
            '--split-pages=1',
            $inputPath,
            $outputDirectory.'/page-%d.pdf',
        ], 'Não foi possível dividir o PDF em páginas.');

        $files = $this->pageFiles($outputDirectory);

        if (count($files) !== $expectedPages) {
            throw new RuntimeException(sprintf(
                'O PDF tem %d páginas, mas o qpdf produziu %d ficheiros.',
                $expectedPages,
                count($files),
            ));
        }

        $pages = [];

        foreach ($files as $index => $file) {
            $info = $metadata[$index + 1] ?? throw new RuntimeException(
                'O pdfinfo não devolveu as dimensões de todas as páginas.',
            );

            $pages[] = [
                'number' => $index + 1,
                'source' => $file,
                'width' => $info['width'],
                'height' => $info['height'],
                'rotation' => $info['rotation'],
            ];
        }

        return $pages;
    }

    /**
     * Normaliza a rotação para o intervalo 0–359.
     *
     * O `/Rotate` do PDF admite valores negativos; a coluna `rotation` é
     * `unsignedSmallInteger`.
     */
    public static function normalizeRotation(int $rotation): int
    {
        return (($rotation % 360) + 360) % 360;
    }

    /**
     * Lê as dimensões e a rotação de todas as páginas numa única chamada.
     *
     * @return array<int, array{width: int, height: int, rotation: int}>
     */
    private function pageMetadata(string $path): array
    {
        $output = $this->run(
            [$this->binary('pdfinfo_binary'), '-f', '1', '-l', '999999', $path],
            'Não foi possível ler as dimensões das páginas.',
        );

        if (! preg_match('/^Pages:\s+(\d+)/m', $output, $pages)) {
            throw new RuntimeException('O pdfinfo não devolveu o número de páginas.');
        }

        $count = (int) $pages[1];

        if ($count < 1) {
            throw new RuntimeException('O PDF não tem páginas.');
        }

        $dimensions = [];

        preg_match_all('/^Page\s+(\d+) size:\s+([\d.]+) x ([\d.]+) pts/m', $output, $sizes, PREG_SET_ORDER);

        foreach ($sizes as $size) {
            $dimensions[(int) $size[1]] = [
                'width' => (int) round((float) $size[2]),
                'height' => (int) round((float) $size[3]),
            ];
        }

        $rotations = [];

        preg_match_all('/^Page\s+(\d+) rot:\s+(-?\d+)/m', $output, $rotated, PREG_SET_ORDER);

        foreach ($rotated as $rotation) {
            $rotations[(int) $rotation[1]] = self::normalizeRotation((int) $rotation[2]);
        }

        $metadata = [];

        for ($number = 1; $number <= $count; $number++) {
            if (! isset($dimensions[$number])) {
                throw new RuntimeException('O pdfinfo não devolveu as dimensões de todas as páginas.');
            }

            $metadata[$number] = [
                'width' => $dimensions[$number]['width'],
                'height' => $dimensions[$number]['height'],
                'rotation' => $rotations[$number] ?? 0,
            ];
        }

        return $metadata;
    }

    /**
     * @return array<int, string>
     */
    private function pageFiles(string $directory): array
    {
        $files = glob($directory.'/page-*.pdf');

        if ($files === false) {
            return [];
        }

        usort($files, function (string $left, string $right): int {
            preg_match('/page-(\d+)\.pdf$/', $left, $leftMatch);
            preg_match('/page-(\d+)\.pdf$/', $right, $rightMatch);

            return (int) ($leftMatch[1] ?? 0) <=> (int) ($rightMatch[1] ?? 0);
        });

        return $files;
    }

    /**
     * @param  array<int, string>  $command
     */
    private function run(array $command, string $message): string
    {
        $process = new Process($command);
        $process->setTimeout(300);
        $process->run();

        if (! $process->isSuccessful()) {
            $details = trim($process->getErrorOutput().' '.$process->getOutput());

            // O detalhe técnico fica no log. O painel mostra só uma mensagem
            // accionável, sem caminhos temporários nem saída em inglês.
            Log::warning('Falha ao executar um comando de processamento de PDF.', [
                'binary' => $command[0] ?? null,
                'details' => $details,
            ]);

            throw new RuntimeException($message);
        }

        return $process->getOutput();
    }

    private function binary(string $key): string
    {
        return (string) config('ebooks.'.$key);
    }

    private function ensureDirectory(string $directory): void
    {
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Não foi possível criar o directório temporário de páginas.');
        }
    }
}
