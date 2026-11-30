<?php

namespace Tests\Unit;

use App\Services\PdfProcessor;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PdfProcessorTest extends TestCase
{
    #[DataProvider('rotations')]
    public function test_rotation_is_normalized_to_an_unsigned_degree(int $input, int $expected): void
    {
        $this->assertSame($expected, PdfProcessor::normalizeRotation($input));
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function rotations(): array
    {
        return [
            'zero' => [0, 0],
            'positiva' => [90, 90],
            'limite' => [359, 359],
            'volta completa' => [360, 0],
            'negativa' => [-90, 270],
            'negativa completa' => [-360, 0],
            'acima de uma volta' => [450, 90],
            'multipla' => [720, 0],
        ];
    }
}
