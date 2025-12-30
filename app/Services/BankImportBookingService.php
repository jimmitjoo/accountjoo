<?php

namespace App\Services;

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BankImportBookingService
{
    protected Organization $organization;

    // Standard account numbers
    protected const BANK_ACCOUNT = '1930';
    protected const RECEIVABLES_ACCOUNT = '1510';
    protected const PAYABLES_ACCOUNT = '2440';

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
    }

    /**
     * Book a single bank transaction as a voucher.
     */
    public function bookTransaction(array $transaction, ?int $invoiceId = null): Voucher
    {
        $date = $transaction['date'];
        $description = $transaction['description'];
        $amount = $transaction['amount'];

        // Get fiscal year for this date
        $fiscalYear = $this->getFiscalYear($date);

        // Get next voucher number
        $voucherNumber = $this->getNextVoucherNumber($fiscalYear);

        // Create voucher
        $voucher = Voucher::create([
            'organization_id' => $this->organization->id,
            'fiscal_year_id' => $fiscalYear->id,
            'voucher_number' => $voucherNumber,
            'date' => $date,
            'description' => $description,
        ]);

        // Create transactions based on type
        if ($amount > 0) {
            $this->createIncomingTransactions($voucher, $amount, $invoiceId);
        } else {
            $this->createOutgoingTransactions($voucher, abs($amount));
        }

        // If invoice is specified, mark it as paid
        if ($invoiceId) {
            $this->markInvoiceAsPaid($invoiceId, $date, $voucher->id);
        }

        return $voucher->load(['transactions.account']);
    }

    /**
     * Book multiple transactions at once.
     */
    public function bookMultipleTransactions(array $transactions, array $invoiceAssignments = []): array
    {
        $vouchers = [];

        foreach ($transactions as $index => $transaction) {
            $invoiceId = $invoiceAssignments[$index]['invoice_id'] ?? null;
            $vouchers[] = $this->bookTransaction($transaction, $invoiceId);
        }

        return $vouchers;
    }

    /**
     * Create transactions for incoming payment.
     */
    protected function createIncomingTransactions(Voucher $voucher, float $amount, ?int $invoiceId): void
    {
        $bankAccount = $this->getAccount(self::BANK_ACCOUNT);
        $receivablesAccount = $this->getAccount(self::RECEIVABLES_ACCOUNT);

        // Debit bank account (money coming in)
        $voucher->transactions()->create([
            'account_id' => $bankAccount->id,
            'debit' => $amount,
            'credit' => 0,
        ]);

        // Credit receivables account
        $voucher->transactions()->create([
            'account_id' => $receivablesAccount->id,
            'debit' => 0,
            'credit' => $amount,
        ]);
    }

    /**
     * Create transactions for outgoing payment.
     */
    protected function createOutgoingTransactions(Voucher $voucher, float $amount): void
    {
        $bankAccount = $this->getAccount(self::BANK_ACCOUNT);
        $payablesAccount = $this->getAccount(self::PAYABLES_ACCOUNT);

        // Debit payables account (reducing debt)
        $voucher->transactions()->create([
            'account_id' => $payablesAccount->id,
            'debit' => $amount,
            'credit' => 0,
        ]);

        // Credit bank account (money going out)
        $voucher->transactions()->create([
            'account_id' => $bankAccount->id,
            'debit' => 0,
            'credit' => $amount,
        ]);
    }

    /**
     * Get fiscal year for a date.
     */
    protected function getFiscalYear(string $date): FiscalYear
    {
        $dateObj = Carbon::parse($date);

        return FiscalYear::where('organization_id', $this->organization->id)
            ->where('start_date', '<=', $dateObj)
            ->where('end_date', '>=', $dateObj)
            ->firstOrFail();
    }

    /**
     * Get next voucher number for fiscal year.
     */
    protected function getNextVoucherNumber(FiscalYear $fiscalYear): int
    {
        $maxNumber = Voucher::where('fiscal_year_id', $fiscalYear->id)->max('voucher_number');

        return ($maxNumber ?? 0) + 1;
    }

    /**
     * Get account by number.
     */
    protected function getAccount(string $number): Account
    {
        return Account::where('organization_id', $this->organization->id)
            ->where('number', $number)
            ->firstOrFail();
    }

    /**
     * Mark invoice as paid.
     */
    protected function markInvoiceAsPaid(int $invoiceId, string $paymentDate, int $voucherId): void
    {
        $invoice = Invoice::find($invoiceId);

        if ($invoice) {
            $invoice->update([
                'status' => 'paid',
                'payment_date' => $paymentDate,
                'payment_voucher_id' => $voucherId,
            ]);
        }
    }
}
