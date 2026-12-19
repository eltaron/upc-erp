<?php

namespace App\Ocr;

/** OCR provider contract. Implementations: TesseractDriver (local binary),
 *  StubDriver (no OCR engine — text files pass through, images return ''). */
interface OcrDriver
{
    public function name(): string;

    public function available(): bool;

    /** Extract raw text from a file on disk. */
    public function extractText(string $path, ?string $mime = null): string;
}
