<?php

namespace App\Ocr;

/** Local Tesseract OCR (ara+eng). Used only when the binary is installed;
 *  no package installation is attempted by the app. */
class TesseractDriver implements OcrDriver
{
    public function name(): string
    {
        return 'tesseract';
    }

    public function binary(): ?string
    {
        $configured = (string) config('saas.ocr.tesseract_binary', '');
        if ($configured !== '' && is_executable($configured)) {
            return $configured;
        }
        foreach (['/usr/bin/tesseract', '/usr/local/bin/tesseract'] as $candidate) {
            if (is_executable($candidate)) {
                return $candidate;
            }
        }
        $found = trim((string) shell_exec('command -v tesseract 2>/dev/null'));

        return $found !== '' ? $found : null;
    }

    public function available(): bool
    {
        return $this->binary() !== null;
    }

    public function extractText(string $path, ?string $mime = null): string
    {
        $binary = $this->binary();
        if (! $binary || ! is_file($path)) {
            return '';
        }
        $lang = (string) config('saas.ocr.languages', 'ara+eng');
        $cmd = escapeshellarg($binary).' '.escapeshellarg($path).' stdout -l '.escapeshellarg($lang).' 2>/dev/null';

        return trim((string) shell_exec($cmd));
    }
}
