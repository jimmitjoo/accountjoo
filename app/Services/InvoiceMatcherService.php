<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Organization;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class InvoiceMatcherService
{
    protected Organization $organization;

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
    }

    /**
     * Find invoices matching a bank transaction.
     *
     * @return array Array of matches with invoice, match_type, and confidence
     */
    public function findMatches(array $transaction): array
    {
        // Only match incoming payments
        if ($transaction['amount'] <= 0) {
            return [];
        }

        $matches = [];

        // Get all matchable invoices (sent or overdue)
        $invoices = Invoice::where('organization_id', $this->organization->id)
            ->whereIn('status', ['sent', 'overdue'])
            ->with(['customer', 'lines'])
            ->get();

        // First try OCR matching (highest confidence)
        $ocrMatches = $this->matchByOcr($invoices, $transaction);
        foreach ($ocrMatches as $match) {
            $matches[] = $match;
        }

        // If OCR matched, return those with highest priority
        if (!empty($ocrMatches)) {
            // Also add amount matches but with lower priority
            $amountMatches = $this->matchByAmount($invoices, $transaction);
            foreach ($amountMatches as $match) {
                // Don't add if already matched by OCR
                $alreadyMatched = collect($matches)->contains(fn ($m) => $m['invoice']->id === $match['invoice']->id);
                if (!$alreadyMatched) {
                    $matches[] = $match;
                }
            }

            return $this->sortByConfidence($matches);
        }

        // Try customer name + amount matching
        $customerMatches = $this->matchByCustomerAndAmount($invoices, $transaction);
        foreach ($customerMatches as $match) {
            $matches[] = $match;
        }

        // If customer matched, return
        if (!empty($customerMatches)) {
            return $this->sortByConfidence($matches);
        }

        // Try amount-only matching (lowest confidence)
        $amountMatches = $this->matchByAmount($invoices, $transaction);
        foreach ($amountMatches as $match) {
            $matches[] = $match;
        }

        return $this->sortByConfidence($matches);
    }

    /**
     * Match by OCR number.
     */
    protected function matchByOcr(Collection $invoices, array $transaction): array
    {
        $matches = [];

        // Get OCR from reference field or extract from description
        $ocr = $transaction['reference'] ?? $this->extractOcrFromDescription($transaction['description']);

        if (empty($ocr)) {
            return [];
        }

        foreach ($invoices as $invoice) {
            if ($invoice->ocr_number === $ocr) {
                $matches[] = [
                    'invoice' => $invoice,
                    'match_type' => 'ocr',
                    'confidence' => 100,
                ];
            }
        }

        return $matches;
    }

    /**
     * Match by amount.
     */
    protected function matchByAmount(Collection $invoices, array $transaction): array
    {
        $matches = [];
        $targetAmount = $transaction['amount'];

        foreach ($invoices as $invoice) {
            $invoiceTotal = $this->calculateInvoiceTotal($invoice);

            // Allow 1 SEK tolerance for rounding
            if (abs($invoiceTotal - $targetAmount) <= 1) {
                $matches[] = [
                    'invoice' => $invoice,
                    'match_type' => 'amount',
                    'confidence' => 60,
                ];
            }
        }

        return $matches;
    }

    /**
     * Match by customer name in description and amount.
     */
    protected function matchByCustomerAndAmount(Collection $invoices, array $transaction): array
    {
        $matches = [];
        $description = Str::upper($transaction['description']);
        $targetAmount = $transaction['amount'];

        foreach ($invoices as $invoice) {
            if (!$invoice->customer) {
                continue;
            }

            $customerName = Str::upper($invoice->customer->name);

            // Check if customer name appears in description
            if (Str::contains($description, $customerName)) {
                $invoiceTotal = $this->calculateInvoiceTotal($invoice);

                // Allow 1 SEK tolerance for rounding
                if (abs($invoiceTotal - $targetAmount) <= 1) {
                    $matches[] = [
                        'invoice' => $invoice,
                        'match_type' => 'customer_amount',
                        'confidence' => 80,
                    ];
                }
            }
        }

        return $matches;
    }

    /**
     * Extract OCR number from description text.
     */
    protected function extractOcrFromDescription(string $description): ?string
    {
        // Look for "OCR" followed by number
        if (preg_match('/OCR\s*(\d+)/i', $description, $matches)) {
            return $matches[1];
        }

        // Look for standalone number that could be OCR (5-25 digits)
        if (preg_match('/\b(\d{5,25})\b/', $description, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Calculate total amount including VAT for an invoice.
     */
    protected function calculateInvoiceTotal(Invoice $invoice): float
    {
        $total = 0;

        foreach ($invoice->lines as $line) {
            $lineTotal = $line->quantity * $line->unit_price;
            $vatAmount = $lineTotal * ($line->vat_rate / 100);
            $total += $lineTotal + $vatAmount;
        }

        return $total;
    }

    /**
     * Sort matches by confidence (highest first).
     */
    protected function sortByConfidence(array $matches): array
    {
        usort($matches, fn ($a, $b) => $b['confidence'] <=> $a['confidence']);

        return $matches;
    }
}
