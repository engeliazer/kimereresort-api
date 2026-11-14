<?php

namespace App\Support;

/**
 * Display formatting for TIN / VRN on invoices (PDF/HTML).
 */
final class TaxDisplayFormat
{
    /**
     * TIN as 123-456-789 (9 digits, non-digits stripped).
     */
    public static function tin(string|int|float|null $tin): string
    {
        if ($tin === null || $tin === '') {
            return '';
        }
        $str = trim((string) $tin);
        if ($str === '') {
            return '';
        }
        // Whole-number part only (avoids "138961931.00" → 11 digits when stripping non-digits)
        if (str_contains($str, '.')) {
            $str = explode('.', $str, 2)[0];
        }
        $digits = preg_replace('/\D/', '', $str) ?? '';
        if (strlen($digits) === 9) {
            return substr($digits, 0, 3).'-'.substr($digits, 3, 3).'-'.substr($digits, 6, 3);
        }

        return trim((string) $tin);
    }

    /**
     * VRN as 40-311969-H (2 digits, 6 digits, trailing letters; input may be raw or already dashed).
     *
     * @param  string|int|null  $vrn  (int loses trailing letter suffix; prefer string from DB)
     */
    public static function vrn(string|int|null $vrn): string
    {
        if ($vrn === null || $vrn === '' || $vrn === 0) {
            return '';
        }
        $original = trim((string) $vrn);
        if ($original === '') {
            return '';
        }
        // Keep only A–Z and digits so hidden unicode / punctuation does not break the pattern
        $clean = strtoupper(preg_replace('/[^\dA-Z]/u', '', $original) ?? '');
        if ($clean !== '' && preg_match('/^(\d{2})(\d{6})([A-Z]+)$/', $clean, $m)) {
            return $m[1].'-'.$m[2].'-'.$m[3];
        }

        return $original;
    }
}
