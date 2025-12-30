<?php

namespace App\Services;

class OcrNumberService
{
    /**
     * Generate an OCR number from an invoice number.
     * Uses Luhn algorithm (modulus 10) for check digit.
     */
    public function generate(int $invoiceNumber): string
    {
        $base = (string) $invoiceNumber;

        // Limit to max 24 digits (leaving room for check digit, max total 25)
        if (strlen($base) > 24) {
            $base = substr($base, 0, 24);
        }

        $checkDigit = $this->calculateCheckDigit($base);

        return $base . $checkDigit;
    }

    /**
     * Generate an OCR number with a custom prefix.
     */
    public function generateWithPrefix(int $invoiceNumber, string $prefix): string
    {
        $base = $prefix . $invoiceNumber;

        // Limit to max 24 digits
        if (strlen($base) > 24) {
            $base = substr($base, 0, 24);
        }

        $checkDigit = $this->calculateCheckDigit($base);

        return $base . $checkDigit;
    }

    /**
     * Calculate check digit using Luhn algorithm (modulus 10).
     */
    public function calculateCheckDigit(string $number): string
    {
        $sum = 0;
        $length = strlen($number);

        // Process from right to left, doubling every second digit
        for ($i = $length - 1; $i >= 0; $i--) {
            $digit = (int) $number[$i];

            // Double every second digit from the right
            if (($length - $i) % 2 === 1) {
                $digit *= 2;

                // If doubling results in > 9, subtract 9
                if ($digit > 9) {
                    $digit -= 9;
                }
            }

            $sum += $digit;
        }

        // Check digit is (10 - (sum mod 10)) mod 10
        $checkDigit = (10 - ($sum % 10)) % 10;

        return (string) $checkDigit;
    }

    /**
     * Validate an OCR number using Luhn algorithm.
     */
    public function validate(string $ocr): bool
    {
        if (strlen($ocr) < 2) {
            return false;
        }

        // Must be numeric
        if (!ctype_digit($ocr)) {
            return false;
        }

        $base = substr($ocr, 0, -1);
        $providedCheckDigit = substr($ocr, -1);
        $calculatedCheckDigit = $this->calculateCheckDigit($base);

        return $providedCheckDigit === $calculatedCheckDigit;
    }

    /**
     * Format OCR number with spaces for readability.
     */
    public function format(string $ocr): string
    {
        return trim(chunk_split($ocr, 4, ' '));
    }

    /**
     * Remove formatting from OCR number.
     */
    public function unformat(string $ocr): string
    {
        return preg_replace('/\s+/', '', $ocr);
    }
}
