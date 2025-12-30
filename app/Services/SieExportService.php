<?php

namespace App\Services;

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Voucher;
use Illuminate\Support\Collection;

class SieExportService
{
    protected Organization $organization;
    protected FiscalYear $fiscalYear;

    public function __construct(Organization $organization, FiscalYear $fiscalYear)
    {
        $this->organization = $organization;
        $this->fiscalYear = $fiscalYear;
    }

    /**
     * Export SIE4 format (complete with vouchers).
     */
    public function exportSie4(): string
    {
        $lines = [];

        // Header
        $lines = array_merge($lines, $this->generateHeader(4));

        // Account plan
        $lines = array_merge($lines, $this->generateAccountPlan());

        // Opening balances (if any)
        $lines = array_merge($lines, $this->generateOpeningBalances());

        // Vouchers with transactions
        $lines = array_merge($lines, $this->generateVouchers());

        return $this->encodeContent(implode("\r\n", $lines));
    }

    /**
     * Export SIE1 format (year-end balances only).
     */
    public function exportSie1(): string
    {
        $lines = [];

        // Header
        $lines = array_merge($lines, $this->generateHeader(1));

        // Account plan
        $lines = array_merge($lines, $this->generateAccountPlan());

        // Closing balances
        $lines = array_merge($lines, $this->generateClosingBalances());

        return $this->encodeContent(implode("\r\n", $lines));
    }

    /**
     * Export SIE2 format (period balances).
     */
    public function exportSie2(): string
    {
        $lines = [];

        // Header
        $lines = array_merge($lines, $this->generateHeader(2));

        // Account plan
        $lines = array_merge($lines, $this->generateAccountPlan());

        // Period balances
        $lines = array_merge($lines, $this->generatePeriodBalances());

        // Closing balances
        $lines = array_merge($lines, $this->generateClosingBalances());

        return $this->encodeContent(implode("\r\n", $lines));
    }

    /**
     * Generate SIE header lines.
     */
    protected function generateHeader(int $sieType): array
    {
        $lines = [];

        $lines[] = '#FLAGGA 0';
        $lines[] = '#PROGRAM "Accountjoo" "1.0"';
        $lines[] = '#FORMAT PC8';
        $lines[] = '#GEN ' . now()->format('Ymd');
        $lines[] = '#SIETYP ' . $sieType;

        // Organization info
        $lines[] = '#FNAMN "' . $this->escapeString($this->organization->name) . '"';
        $lines[] = '#ORGNR ' . $this->formatOrgNumber($this->organization->org_number);

        // Fiscal year info
        $startDate = $this->fiscalYear->start_date->format('Ymd');
        $endDate = $this->fiscalYear->end_date->format('Ymd');
        $lines[] = "#RAR 0 {$startDate} {$endDate}";

        return $lines;
    }

    /**
     * Generate account plan lines.
     */
    protected function generateAccountPlan(): array
    {
        $lines = [];

        $accounts = Account::where('organization_id', $this->organization->id)
            ->orderBy('number')
            ->get();

        foreach ($accounts as $account) {
            $lines[] = '#KONTO ' . $account->number . ' "' . $this->escapeString($account->name) . '"';
        }

        return $lines;
    }

    /**
     * Generate opening balances.
     */
    protected function generateOpeningBalances(): array
    {
        // For now, return empty - opening balances would come from previous fiscal year
        return [];
    }

    /**
     * Generate closing balances (UB).
     */
    protected function generateClosingBalances(): array
    {
        $lines = [];

        $balances = $this->calculateAccountBalances();

        foreach ($balances as $accountNumber => $balance) {
            if (abs($balance) > 0.001) {
                $lines[] = "#UB 0 {$accountNumber} " . $this->formatAmount($balance);
            }
        }

        return $lines;
    }

    /**
     * Generate period balances (PSALDO).
     */
    protected function generatePeriodBalances(): array
    {
        $lines = [];

        $periodBalances = $this->calculatePeriodBalances();

        foreach ($periodBalances as $period => $accounts) {
            foreach ($accounts as $accountNumber => $balance) {
                if (abs($balance) > 0.001) {
                    $lines[] = "#PSALDO 0 {$period} {$accountNumber} " . $this->formatAmount($balance);
                }
            }
        }

        return $lines;
    }

    /**
     * Generate vouchers with transactions.
     */
    protected function generateVouchers(): array
    {
        $lines = [];

        $vouchers = Voucher::where('fiscal_year_id', $this->fiscalYear->id)
            ->with(['transactions.account'])
            ->orderBy('voucher_number')
            ->get();

        foreach ($vouchers as $voucher) {
            $date = $voucher->date->format('Ymd');
            $description = $this->escapeString($voucher->description ?? '');

            $lines[] = '#VER "" ' . $voucher->voucher_number . ' ' . $date . ' "' . $description . '"';
            $lines[] = '{';

            foreach ($voucher->transactions as $transaction) {
                $accountNumber = $transaction->account->number;
                $amount = $transaction->debit > 0 ? $transaction->debit : -$transaction->credit;

                $lines[] = '#TRANS ' . $accountNumber . ' {} ' . $this->formatAmount($amount);
            }

            $lines[] = '}';
        }

        return $lines;
    }

    /**
     * Calculate account balances for the fiscal year.
     */
    protected function calculateAccountBalances(): array
    {
        $balances = [];

        $vouchers = Voucher::where('fiscal_year_id', $this->fiscalYear->id)
            ->with(['transactions.account'])
            ->get();

        foreach ($vouchers as $voucher) {
            foreach ($voucher->transactions as $transaction) {
                $accountNumber = $transaction->account->number;

                if (!isset($balances[$accountNumber])) {
                    $balances[$accountNumber] = 0;
                }

                $balances[$accountNumber] += $transaction->debit - $transaction->credit;
            }
        }

        ksort($balances);

        return $balances;
    }

    /**
     * Calculate period balances (monthly).
     */
    protected function calculatePeriodBalances(): array
    {
        $periodBalances = [];

        $vouchers = Voucher::where('fiscal_year_id', $this->fiscalYear->id)
            ->with(['transactions.account'])
            ->get();

        foreach ($vouchers as $voucher) {
            $period = $voucher->date->format('Ym'); // e.g., 202401

            if (!isset($periodBalances[$period])) {
                $periodBalances[$period] = [];
            }

            foreach ($voucher->transactions as $transaction) {
                $accountNumber = $transaction->account->number;

                if (!isset($periodBalances[$period][$accountNumber])) {
                    $periodBalances[$period][$accountNumber] = 0;
                }

                $periodBalances[$period][$accountNumber] += $transaction->debit - $transaction->credit;
            }
        }

        ksort($periodBalances);

        return $periodBalances;
    }

    /**
     * Format organization number (remove dash).
     */
    protected function formatOrgNumber(string $orgNumber): string
    {
        return str_replace('-', '', $orgNumber);
    }

    /**
     * Format amount for SIE.
     */
    protected function formatAmount(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    /**
     * Escape special characters in strings.
     */
    protected function escapeString(string $str): string
    {
        return str_replace('"', '\\"', $str);
    }

    /**
     * Encode content to PC8 (CP437) format.
     * Note: For simplicity, we're using UTF-8 which most modern systems accept.
     * A full implementation would convert to CP437.
     */
    protected function encodeContent(string $content): string
    {
        // For modern compatibility, we keep UTF-8
        // A strict SIE implementation would convert to CP437:
        // return mb_convert_encoding($content, 'CP437', 'UTF-8');
        return $content;
    }
}
