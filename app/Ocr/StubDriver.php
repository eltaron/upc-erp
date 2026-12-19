<?php

namespace App\Ocr;

/**
 * Fallback when no OCR engine is installed: plain-text uploads pass
 * through (useful for emailed invoices / tests); images yield no text and
 * the record is flagged for manual entry instead of pretending to read.
 */
class StubDriver implements OcrDriver
{
    public function name(): string
    {
        return 'stub';
    }

    public function available(): bool
    {
        return true;
    }

    public function extractText(string $path, ?string $mime = null): string
    {
        if ($mime && str_starts_with($mime, 'text/') && is_file($path)) {
            return trim((string) file_get_contents($path));
        }

        return '';
    }
}
