<?php

namespace App\Ocr;

/**
 * Heuristic invoice field extraction from OCR text (Arabic + English).
 * Returns best-effort fields; a human reviews the draft payable before
 * approval, so misses are safe.
 */
class InvoiceExtractor
{
    /** @return array{supplier:?string, invoice_no:?string, date:?string, subtotal:?float, vat:?float, total:?float, currency:?string} */
    public function extract(string $text): array
    {
        $normalized = $this->normalizeDigits($text);

        return [
            'supplier' => $this->supplier($normalized),
            'invoice_no' => $this->match($normalized, '/(?:invoice\s*(?:no|number|#)|فاتورة\s*(?:رقم)?|رقم\s*الفاتورة)\s*[:#]?\s*([A-Za-z0-9\-\/]+)/iu'),
            'date' => $this->date($normalized),
            'subtotal' => $this->amount($normalized, ['subtotal', 'المبلغ قبل الضريبة', 'الإجمالي قبل الضريبة', 'المجموع الفرعي']),
            'vat' => $this->amount($normalized, ['vat', 'tax', 'ضريبة القيمة المضافة', 'الضريبة']),
            'total' => $this->amount($normalized, ['grand total', 'total due', 'amount due', 'total', 'الإجمالي المستحق', 'المبلغ المستحق', 'الإجمالي', 'المجموع']),
            'currency' => $this->currency($normalized),
        ];
    }

    private function normalizeDigits(string $text): string
    {
        return strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => ',']);
    }

    private function match(string $text, string $pattern): ?string
    {
        return preg_match($pattern, $text, $m) ? trim($m[1]) : null;
    }

    private function supplier(string $text): ?string
    {
        if ($name = $this->match($text, '/(?:supplier|vendor|from|المورد|البائع)\s*[:：]\s*(.+)/iu')) {
            return mb_substr(trim($name), 0, 120);
        }
        // First non-empty line is usually the letterhead.
        foreach (preg_split('/\R/', $text) as $line) {
            $line = trim($line);
            if (mb_strlen($line) >= 3 && ! preg_match('/invoice|فاتورة/iu', $line)) {
                return mb_substr($line, 0, 120);
            }
        }

        return null;
    }

    private function date(string $text): ?string
    {
        if (preg_match('/(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $text, $m)) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        if (preg_match('/(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/', $text, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return null;
    }

    private function amount(string $text, array $labels): ?float
    {
        foreach ($labels as $label) {
            $pattern = '/'.preg_quote($label, '/').'\s*[:：]?\s*(?:SAR|EGP|ر\.س|جنيه)?\s*([0-9][0-9,]*\.?[0-9]*)/iu';
            if (preg_match($pattern, $text, $m)) {
                return (float) str_replace(',', '', $m[1]);
            }
        }

        return null;
    }

    private function currency(string $text): ?string
    {
        return match (true) {
            (bool) preg_match('/\bSAR\b|ر\.س|ريال/iu', $text) => 'SAR',
            (bool) preg_match('/\bEGP\b|جنيه|ج\.م/iu', $text) => 'EGP',
            (bool) preg_match('/\bUSD\b|\$/u', $text) => 'USD',
            default => null,
        };
    }
}
