<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;

class InvoiceVoucherService
{
    /**
     * Create a voucher for a sent invoice.
     */
    public function createVoucher(Invoice $invoice): Voucher
    {
        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        return DB::transaction(function () use ($invoice, $organizationId, $fiscalYearId) {
            // Get next voucher number
            $maxNumber = Voucher::where('organization_id', $organizationId)
                ->where('fiscal_year_id', $fiscalYearId)
                ->max('voucher_number') ?? 0;

            $voucher = Voucher::create([
                'organization_id' => $organizationId,
                'fiscal_year_id' => $fiscalYearId,
                'voucher_number' => $maxNumber + 1,
                'date' => $invoice->invoice_date,
                'description' => 'Faktura #' . str_pad($invoice->invoice_number, 4, '0', STR_PAD_LEFT) . ' - ' . $invoice->customer->name,
            ]);

            // Get required accounts
            $accountsReceivable = $this->getAccountsReceivable($organizationId);
            $vatAccounts = $this->getVatAccounts($organizationId);

            $totalIncludingVat = $invoice->totalIncludingVat();
            $vatByRate = [];

            // Create revenue transactions (credit)
            foreach ($invoice->lines as $line) {
                $accountId = $line->account_id ?? $this->getDefaultRevenueAccount($organizationId)->id;

                Transaction::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $accountId,
                    'description' => $line->description,
                    'debit' => 0,
                    'credit' => $line->totalExcludingVat(),
                ]);

                // Accumulate VAT by rate
                $vatRate = $line->vat_rate;
                if (!isset($vatByRate[$vatRate])) {
                    $vatByRate[$vatRate] = 0;
                }
                $vatByRate[$vatRate] += $line->vatAmount();
            }

            // Create VAT transactions (credit)
            foreach ($vatByRate as $vatRate => $vatAmount) {
                if ($vatAmount > 0 && isset($vatAccounts[$vatRate])) {
                    Transaction::create([
                        'voucher_id' => $voucher->id,
                        'account_id' => $vatAccounts[$vatRate]->id,
                        'description' => "Utgående moms {$vatRate}%",
                        'debit' => 0,
                        'credit' => $vatAmount,
                    ]);
                }
            }

            // Create accounts receivable transaction (debit)
            Transaction::create([
                'voucher_id' => $voucher->id,
                'account_id' => $accountsReceivable->id,
                'description' => 'Kundfordran',
                'debit' => $totalIncludingVat,
                'credit' => 0,
            ]);

            // Link voucher to invoice
            $invoice->update(['voucher_id' => $voucher->id]);

            return $voucher;
        });
    }

    /**
     * Get the accounts receivable account (1510).
     */
    private function getAccountsReceivable(int $organizationId): Account
    {
        return Account::where('organization_id', $organizationId)
            ->where('number', '1510')
            ->first() ?? Account::create([
                'organization_id' => $organizationId,
                'number' => '1510',
                'name' => 'Kundfordringar',
                'type' => 'asset',
            ]);
    }

    /**
     * Get VAT accounts by rate.
     */
    private function getVatAccounts(int $organizationId): array
    {
        $accounts = [];

        // 25% VAT - 2610
        $accounts[25] = Account::where('organization_id', $organizationId)
            ->where('number', '2610')
            ->first() ?? Account::create([
                'organization_id' => $organizationId,
                'number' => '2610',
                'name' => 'Utgående moms 25%',
                'type' => 'liability',
                'vat_code' => '25',
            ]);

        // 12% VAT - 2620
        $accounts[12] = Account::where('organization_id', $organizationId)
            ->where('number', '2620')
            ->first() ?? Account::create([
                'organization_id' => $organizationId,
                'number' => '2620',
                'name' => 'Utgående moms 12%',
                'type' => 'liability',
                'vat_code' => '12',
            ]);

        // 6% VAT - 2630
        $accounts[6] = Account::where('organization_id', $organizationId)
            ->where('number', '2630')
            ->first() ?? Account::create([
                'organization_id' => $organizationId,
                'number' => '2630',
                'name' => 'Utgående moms 6%',
                'type' => 'liability',
                'vat_code' => '6',
            ]);

        return $accounts;
    }

    /**
     * Get the default revenue account (3000).
     */
    private function getDefaultRevenueAccount(int $organizationId): Account
    {
        return Account::where('organization_id', $organizationId)
            ->where('number', '3000')
            ->first() ?? Account::create([
                'organization_id' => $organizationId,
                'number' => '3000',
                'name' => 'Försäljning',
                'type' => 'revenue',
            ]);
    }

    /**
     * Create a payment voucher for a paid invoice.
     */
    public function createPaymentVoucher(Invoice $invoice, string $paymentDate): Voucher
    {
        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        return DB::transaction(function () use ($invoice, $paymentDate, $organizationId, $fiscalYearId) {
            // Get next voucher number
            $maxNumber = Voucher::where('organization_id', $organizationId)
                ->where('fiscal_year_id', $fiscalYearId)
                ->max('voucher_number') ?? 0;

            $voucher = Voucher::create([
                'organization_id' => $organizationId,
                'fiscal_year_id' => $fiscalYearId,
                'voucher_number' => $maxNumber + 1,
                'date' => $paymentDate,
                'description' => 'Betalning faktura #' . str_pad($invoice->invoice_number, 4, '0', STR_PAD_LEFT) . ' - ' . $invoice->customer->name,
            ]);

            // Get required accounts
            $accountsReceivable = $this->getAccountsReceivable($organizationId);
            $bankAccount = $this->getBankAccount($organizationId);

            $totalIncludingVat = $invoice->totalIncludingVat();

            // Debit bank account
            Transaction::create([
                'voucher_id' => $voucher->id,
                'account_id' => $bankAccount->id,
                'description' => 'Betalning från kund',
                'debit' => $totalIncludingVat,
                'credit' => 0,
            ]);

            // Credit accounts receivable
            Transaction::create([
                'voucher_id' => $voucher->id,
                'account_id' => $accountsReceivable->id,
                'description' => 'Kundfordran reglerad',
                'debit' => 0,
                'credit' => $totalIncludingVat,
            ]);

            // Link payment voucher to invoice
            $invoice->update([
                'payment_voucher_id' => $voucher->id,
                'payment_date' => $paymentDate,
                'status' => 'paid',
            ]);

            return $voucher;
        });
    }

    /**
     * Get the bank account (1930).
     */
    private function getBankAccount(int $organizationId): Account
    {
        return Account::where('organization_id', $organizationId)
            ->where('number', '1930')
            ->first() ?? Account::create([
                'organization_id' => $organizationId,
                'number' => '1930',
                'name' => 'Företagskonto',
                'type' => 'asset',
            ]);
    }
}
