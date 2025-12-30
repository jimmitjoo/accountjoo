<?php

namespace App\Services;

class BankTransactionParser
{
    /**
     * Detect the bank format from CSV content.
     */
    public function detectFormat(string $content): ?string
    {
        $lines = explode("\n", trim($content));

        if (empty($lines)) {
            return null;
        }

        // Swedbank has a header starting with "* Transaktioner Period"
        if (str_starts_with($lines[0], '* Transaktioner Period')) {
            return 'swedbank';
        }

        // SEB format - check first line for column headers
        $firstLine = $lines[0];

        // SEB formats have "Bokförd" as first column header
        if (str_contains($firstLine, 'Bokförd')) {
            return 'seb';
        }

        return null;
    }

    /**
     * Parse bank transactions from CSV content.
     */
    public function parse(string $content): array
    {
        $format = $this->detectFormat($content);

        if ($format === null) {
            return [];
        }

        return match ($format) {
            'swedbank' => $this->parseSwedbank($content),
            'seb' => $this->parseSeb($content),
            default => [],
        };
    }

    /**
     * Parse Swedbank CSV format.
     */
    protected function parseSwedbank(string $content): array
    {
        $lines = explode("\n", trim($content));
        $transactions = [];

        // Skip header line and column headers (first 2 lines)
        for ($i = 2; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if (empty($line)) {
                continue;
            }

            $row = str_getcsv($line, ',', '"');

            if (count($row) < 12) {
                continue;
            }

            // Swedbank format:
            // Radnummer,Clearingnummer,Kontonummer,Produkt,Valuta,Bokföringsdag,Transaktionsdag,Valutadag,Referens,Beskrivning,Belopp,Bokfört saldo
            $transactions[] = [
                'date' => $row[5], // Bokföringsdag
                'description' => $row[9], // Beskrivning
                'amount' => $this->parseAmount($row[10], '.'),
                'balance' => $this->parseAmount($row[11], '.'),
                'reference' => $row[8], // Referens
                'type' => $this->determineTransactionType($row[9], $this->parseAmount($row[10], '.')),
            ];
        }

        return $transactions;
    }

    /**
     * Parse SEB CSV format (semicolon, comma, or tab separated).
     */
    protected function parseSeb(string $content): array
    {
        $lines = explode("\n", trim($content));
        $transactions = [];

        if (empty($lines)) {
            return [];
        }

        // Detect delimiter from header line
        $delimiter = $this->detectDelimiter($lines[0]);
        $useSwedishDecimal = $delimiter !== ','; // If not comma delimiter, uses Swedish decimal format

        // Skip header line
        for ($i = 1; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if (empty($line)) {
                continue;
            }

            $row = $this->parseCsvLine($line, $delimiter);

            if (count($row) < 6) {
                continue;
            }

            // SEB format:
            // Bokförd, Valutadatum, Text, Typ, Insättningar/uttag, Bokfört saldo
            $decimalSeparator = $useSwedishDecimal ? ',' : '.';

            $transactions[] = [
                'date' => $row[0], // Bokförd
                'description' => $row[2], // Text
                'amount' => $this->parseAmount($row[4], $decimalSeparator),
                'balance' => $this->parseAmount($row[5], $decimalSeparator),
                'reference' => $this->extractReference($row[2]),
                'type' => $row[3], // Typ
            ];
        }

        return $transactions;
    }

    /**
     * Detect the delimiter used in a CSV line.
     */
    protected function detectDelimiter(string $line): string
    {
        // Check for tab first (most specific)
        if (str_contains($line, "\t")) {
            return "\t";
        }

        // Check for semicolon
        if (str_contains($line, ';')) {
            return ';';
        }

        // Default to comma
        return ',';
    }

    /**
     * Parse a CSV line with the given delimiter.
     */
    protected function parseCsvLine(string $line, string $delimiter): array
    {
        if ($delimiter === "\t") {
            return explode("\t", $line);
        }

        return str_getcsv($line, $delimiter, '"');
    }

    /**
     * Parse amount string to float, handling different decimal separators.
     */
    protected function parseAmount(string $amount, string $decimalSeparator): float
    {
        $amount = trim($amount);

        // Remove any spaces (thousand separators)
        $amount = str_replace(' ', '', $amount);

        if ($decimalSeparator === ',') {
            // Swedish format: replace comma with dot
            $amount = str_replace(',', '.', $amount);
        }

        return (float) $amount;
    }

    /**
     * Extract reference (like bankgiro number) from description.
     */
    protected function extractReference(string $description): ?string
    {
        // Look for BG pattern (bankgiro)
        if (preg_match('/BG\s*[\d-]+/', $description, $matches)) {
            return trim($matches[0]);
        }

        // Look for PG pattern (plusgiro)
        if (preg_match('/PG\s*[\d-]+/', $description, $matches)) {
            return trim($matches[0]);
        }

        return null;
    }

    /**
     * Determine transaction type from description and amount.
     */
    protected function determineTransactionType(string $description, float $amount): string
    {
        $description = strtolower($description);

        if (str_contains($description, 'bankgiro') || str_contains($description, 'bg ')) {
            return $amount > 0 ? 'incoming_bankgiro' : 'outgoing_bankgiro';
        }

        if (str_contains($description, 'swish')) {
            return $amount > 0 ? 'incoming_swish' : 'outgoing_swish';
        }

        if (str_contains($description, 'hyra') || str_contains($description, 'lokal')) {
            return 'rent';
        }

        if (str_contains($description, 'skatteverket')) {
            return 'tax_payment';
        }

        return $amount > 0 ? 'incoming' : 'outgoing';
    }
}
