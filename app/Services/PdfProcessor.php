<?php

namespace App\Services;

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
        $this->run([$this->binary('qpdf_binary'), '--check', $inputPath], 'O PDF não passou na validação do qpdf.');

        $expectedPages = $this->pageCount($inputPath);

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
            $info = $this->inspectPage($file);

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
     * @return array{width: int, height: int, rotation: int}
     */
    public function inspectPage(string $path): array
    {
        $output = $this->run([$this->binary('pdfinfo_binary'), $path], 'Não foi possível ler as dimensões da página.');

        if (! preg_match('/^Page size:\s+([\d.]+) x ([\d.]+) pts/m', $output, $size)) {
            throw new RuntimeException('O pdfinfo não devolveu as dimensões da página.');
        }

        $rotation = 0;

        if (preg_match('/^Page rot:\s+(-?\d+)/m', $output, $rot)) {
            $rotation = (int) $rot[1];
        }

        return [
            'width' => (int) round((float) $size[1]),
            'height' => (int) round((float) $size[2]),
            'rotation' => $rotation,
        ];
    }

    private function pageCount(string $path): int
    {
        $output = $this->run([$this->binary('pdfinfo_binary'), $path], 'Não foi possível ler o número de páginas.');

        if (! preg_match('/^Pages:\s+(\d+)/m', $output, $matches)) {
            throw new RuntimeException('O pdfinfo não devolveu o número de páginas.');
        }

        return (int) $matches[1];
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

            throw new RuntimeException($message.' '.$details);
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
