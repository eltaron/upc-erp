<?php

namespace App\Ocr;

/** Picks the configured/available OCR driver. */
class OcrService
{
    public function driver(): OcrDriver
    {
        $configured = (string) config('saas.ocr.driver', 'auto');
        $tesseract = new TesseractDriver;
        if ($configured === 'tesseract' || ($configured === 'auto' && $tesseract->available())) {
            return $tesseract;
        }

        return new StubDriver;
    }
}
