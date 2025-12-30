<?php

namespace App\Services;

use thiagoalessio\TesseractOCR\TesseractOCR;

class OcrService
{
    /**
     * Extract text from an image file.
     */
    public function extractText(string $imagePath): string
    {
        $ocr = new TesseractOCR($imagePath);
        $ocr->lang('swe', 'eng');

        return $ocr->run();
    }

    /**
     * Extract structured data from OCR text.
     * Returns array with: date, amount, supplier, vat
     */
    public function parseReceiptData(string $text): array
    {
        $data = [
            'date' => null,
            'amount' => null,
            'vat' => null,
            'supplier' => null,
            'raw_text' => $text,
        ];

        // Extract date (common Swedish formats: YYYY-MM-DD, DD/MM/YYYY, DD.MM.YYYY)
        if (preg_match('/(\d{4}[-\/\.]\d{2}[-\/\.]\d{2})/u', $text, $matches)) {
            $data['date'] = $this->normalizeDate($matches[1]);
        } elseif (preg_match('/(\d{2}[-\/\.]\d{2}[-\/\.]\d{4})/u', $text, $matches)) {
            $data['date'] = $this->normalizeDate($matches[1]);
        }

        // Extract amounts (look for patterns like "123,45" or "1 234,56" with SEK/kr)
        // Look for total amount (Totalt, Att betala, Summa)
        $amountPatterns = [
            '/(?:totalt|att\s+betala|summa|total)[:\s]*(\d[\d\s]*[,\.]\d{2})/iu',
            '/(\d[\d\s]*[,\.]\d{2})\s*(?:sek|kr)/iu',
            '/(?:belopp|amount)[:\s]*(\d[\d\s]*[,\.]\d{2})/iu',
        ];

        foreach ($amountPatterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $data['amount'] = $this->normalizeAmount($matches[1]);
                break;
            }
        }

        // Extract VAT (Moms)
        $vatPatterns = [
            '/(?:moms|vat|mva)[:\s]*(\d[\d\s]*[,\.]\d{2})/iu',
            '/(?:varav\s+moms)[:\s]*(\d[\d\s]*[,\.]\d{2})/iu',
        ];

        foreach ($vatPatterns as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $data['vat'] = $this->normalizeAmount($matches[1]);
                break;
            }
        }

        // Extract supplier (usually first line or after company identifiers)
        $lines = array_filter(array_map('trim', explode("\n", $text)));
        if (!empty($lines)) {
            // First non-empty line is often the company name
            $firstLine = reset($lines);
            if (strlen($firstLine) > 2 && strlen($firstLine) < 100) {
                $data['supplier'] = $firstLine;
            }
        }

        // Look for org number pattern (XXXXXX-XXXX)
        if (preg_match('/(\d{6}[-\s]?\d{4})/u', $text, $matches)) {
            $data['org_number'] = preg_replace('/\s/', '', $matches[1]);
        }

        return $data;
    }

    /**
     * Normalize date to Y-m-d format.
     */
    private function normalizeDate(string $date): ?string
    {
        $date = str_replace(['/', '.'], '-', $date);

        // Check if format is DD-MM-YYYY and convert to YYYY-MM-DD
        if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $date, $matches)) {
            return "{$matches[3]}-{$matches[2]}-{$matches[1]}";
        }

        // Already YYYY-MM-DD format
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        return null;
    }

    /**
     * Normalize amount to float.
     */
    private function normalizeAmount(string $amount): float
    {
        // Remove spaces and convert comma to dot
        $amount = str_replace(' ', '', $amount);
        $amount = str_replace(',', '.', $amount);

        return (float) $amount;
    }

    /**
     * Suggest account based on supplier and historical data.
     */
    public function suggestAccount(string $supplier, int $organizationId): ?int
    {
        // Look for previous transactions with similar supplier
        $previousVoucher = \App\Models\Voucher::where('organization_id', $organizationId)
            ->where('description', 'LIKE', "%{$supplier}%")
            ->with('transactions.account')
            ->latest()
            ->first();

        if ($previousVoucher) {
            // Find the expense account (debit side, account starting with 4-8)
            $expenseTransaction = $previousVoucher->transactions
                ->filter(fn($t) => $t->debit > 0 && str_starts_with($t->account->number, '4') ||
                                   str_starts_with($t->account->number, '5') ||
                                   str_starts_with($t->account->number, '6') ||
                                   str_starts_with($t->account->number, '7'))
                ->first();

            if ($expenseTransaction) {
                return $expenseTransaction->account_id;
            }
        }

        return null;
    }
}
