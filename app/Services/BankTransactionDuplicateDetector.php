<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Voucher;
use Carbon\Carbon;

class BankTransactionDuplicateDetector
{
    protected Organization $organization;
    protected array $existingTransactions = [];

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
        $this->loadExistingTransactions();
    }

    /**
     * Load existing vouchers that could be duplicates.
     */
    protected function loadExistingTransactions(): void
    {
        // Load vouchers from the last 12 months with their transaction amounts
        $oneYearAgo = Carbon::now()->subYear();

        $vouchers = Voucher::where('organization_id', $this->organization->id)
            ->where('date', '>=', $oneYearAgo)
            ->with('transactions')
            ->get();

        foreach ($vouchers as $voucher) {
            // Get the main transaction amount (first debit or credit that's not zero)
            $mainTransaction = $voucher->transactions->first(function ($t) {
                return $t->debit > 0 || $t->credit > 0;
            });

            if ($mainTransaction) {
                $amount = $mainTransaction->debit > 0 ? $mainTransaction->debit : -$mainTransaction->credit;

                $this->existingTransactions[] = [
                    'voucher_id' => $voucher->id,
                    'voucher_number' => $voucher->voucher_number,
                    'date' => $voucher->date->format('Y-m-d'),
                    'description' => $voucher->description,
                    'amount' => $amount,
                ];
            }
        }
    }

    /**
     * Check a single transaction for potential duplicates.
     *
     * @return array|null Duplicate info if found, null otherwise
     */
    public function checkForDuplicate(array $transaction): ?array
    {
        $date = $transaction['date'];
        $amount = abs($transaction['amount']);
        $description = $transaction['description'] ?? '';

        foreach ($this->existingTransactions as $existing) {
            // Check if same date and similar amount
            $existingAmount = abs($existing['amount']);
            $amountDiff = abs($amount - $existingAmount);
            $amountMatch = $amountDiff < 0.01; // Allow for small rounding differences

            // Check date match (exact or within 1 day for bank processing delays)
            $existingDate = Carbon::parse($existing['date']);
            $transactionDate = Carbon::parse($date);
            $daysDiff = abs($existingDate->diffInDays($transactionDate));
            $dateMatch = $daysDiff <= 1;

            if ($amountMatch && $dateMatch) {
                // Calculate description similarity
                $similarity = $this->calculateSimilarity($description, $existing['description']);

                return [
                    'voucher_id' => $existing['voucher_id'],
                    'voucher_number' => $existing['voucher_number'],
                    'voucher_date' => $existing['date'],
                    'voucher_description' => $existing['description'],
                    'voucher_amount' => $existing['amount'],
                    'confidence' => $this->calculateConfidence($dateMatch, $amountMatch, $similarity),
                    'description_similarity' => $similarity,
                ];
            }
        }

        return null;
    }

    /**
     * Check multiple transactions for duplicates.
     *
     * @return array Array of duplicate info indexed by transaction index
     */
    public function checkTransactions(array $transactions): array
    {
        $duplicates = [];

        foreach ($transactions as $index => $transaction) {
            $duplicate = $this->checkForDuplicate($transaction);
            if ($duplicate) {
                $duplicates[$index] = $duplicate;
            }
        }

        return $duplicates;
    }

    /**
     * Calculate string similarity between two descriptions.
     */
    protected function calculateSimilarity(string $str1, string $str2): int
    {
        $str1 = strtolower(trim($str1));
        $str2 = strtolower(trim($str2));

        if (empty($str1) || empty($str2)) {
            return 0;
        }

        if ($str1 === $str2) {
            return 100;
        }

        // Use similar_text for similarity percentage
        similar_text($str1, $str2, $percent);

        return (int) round($percent);
    }

    /**
     * Calculate overall confidence that this is a duplicate.
     */
    protected function calculateConfidence(bool $dateMatch, bool $amountMatch, int $descriptionSimilarity): int
    {
        $confidence = 0;

        // Amount match is weighted heavily
        if ($amountMatch) {
            $confidence += 50;
        }

        // Date match adds confidence
        if ($dateMatch) {
            $confidence += 30;
        }

        // Description similarity adds remaining confidence
        $confidence += (int) ($descriptionSimilarity * 0.2);

        return min(100, $confidence);
    }
}
