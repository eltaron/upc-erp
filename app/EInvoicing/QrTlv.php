<?php

namespace App\EInvoicing;

/**
 * ZATCA QR code payload: TLV (tag-length-value) fields, base64-encoded.
 * Tags: 1 seller name, 2 VAT number, 3 timestamp (ISO8601), 4 total with
 * VAT, 5 VAT amount. (Phase-2 adds hash/signature tags 6-9 once the
 * taxpayer certificate is onboarded.)
 */
class QrTlv
{
    public static function encode(string $seller, string $vatNumber, string $timestamp, string $total, string $vat): string
    {
        $tlv = '';
        foreach ([1 => $seller, 2 => $vatNumber, 3 => $timestamp, 4 => $total, 5 => $vat] as $tag => $value) {
            $tlv .= chr($tag).chr(strlen($value)).$value;
        }

        return base64_encode($tlv);
    }

    /** Decode back to [tag => value] (verification/tests). */
    public static function decode(string $base64): array
    {
        $bin = base64_decode($base64, true) ?: '';
        $out = [];
        $i = 0;
        while ($i + 2 <= strlen($bin)) {
            $tag = ord($bin[$i]);
            $len = ord($bin[$i + 1]);
            $out[$tag] = substr($bin, $i + 2, $len);
            $i += 2 + $len;
        }

        return $out;
    }
}
