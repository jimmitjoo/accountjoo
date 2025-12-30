<?php

namespace App\Livewire\Reports;

use App\Models\Account;
use App\Models\Transaction;
use Livewire\Component;

class GeneralLedger extends Component
{
    public ?int $accountId = null;
    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public float $openingBalance = 0;
    public float $closingBalance = 0;
    public float $periodDebit = 0;
    public float $periodCredit = 0;

    public function mount()
    {
        $fiscalYearId = session('current_fiscal_year_id');
        if ($fiscalYearId) {
            $fiscalYear = \App\Models\FiscalYear::find($fiscalYearId);
            if ($fiscalYear) {
                $this->dateFrom = $fiscalYear->start_date->format('Y-m-d');
                $this->dateTo = $fiscalYear->end_date->format('Y-m-d');
            }
        }
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['accountId', 'dateFrom', 'dateTo'])) {
            $this->calculateBalances();
        }
    }

    private function calculateBalances()
    {
        if (!$this->accountId) {
            $this->openingBalance = 0;
            $this->closingBalance = 0;
            $this->periodDebit = 0;
            $this->periodCredit = 0;
            return;
        }

        $organizationId = session('current_organization_id');
        $account = Account::find($this->accountId);

        if (!$account || $account->organization_id !== $organizationId) {
            return;
        }

        // Calculate opening balance (all transactions before dateFrom)
        $openingQuery = Transaction::where('account_id', $this->accountId)
            ->whereHas('voucher', function ($q) use ($organizationId) {
                $q->where('organization_id', $organizationId);
                if ($this->dateFrom) {
                    $q->where('date', '<', $this->dateFrom);
                }
            });

        $openingDebit = (float) $openingQuery->sum('debit');
        $openingCredit = (float) $openingQuery->sum('credit');

        // For asset/expense accounts: debit increases balance
        // For liability/equity/revenue accounts: credit increases balance
        if (in_array($account->type, ['asset', 'expense'])) {
            $this->openingBalance = $openingDebit - $openingCredit;
        } else {
            $this->openingBalance = $openingCredit - $openingDebit;
        }

        // Calculate period totals
        $periodQuery = Transaction::where('account_id', $this->accountId)
            ->whereHas('voucher', function ($q) use ($organizationId) {
                $q->where('organization_id', $organizationId);
                if ($this->dateFrom) {
                    $q->where('date', '>=', $this->dateFrom);
                }
                if ($this->dateTo) {
                    $q->where('date', '<=', $this->dateTo);
                }
            });

        $this->periodDebit = (float) (clone $periodQuery)->sum('debit');
        $this->periodCredit = (float) (clone $periodQuery)->sum('credit');

        // Calculate closing balance
        if (in_array($account->type, ['asset', 'expense'])) {
            $this->closingBalance = $this->openingBalance + $this->periodDebit - $this->periodCredit;
        } else {
            $this->closingBalance = $this->openingBalance + $this->periodCredit - $this->periodDebit;
        }
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $accounts = Account::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $transactions = collect();

        if ($this->accountId) {
            $this->calculateBalances();

            $transactions = Transaction::where('account_id', $this->accountId)
                ->whereHas('voucher', function ($q) use ($organizationId) {
                    $q->where('organization_id', $organizationId);
                    if ($this->dateFrom) {
                        $q->where('date', '>=', $this->dateFrom);
                    }
                    if ($this->dateTo) {
                        $q->where('date', '<=', $this->dateTo);
                    }
                })
                ->with(['voucher'])
                ->get()
                ->sortBy('voucher.date');
        }

        return view('livewire.reports.general-ledger', [
            'accounts' => $accounts,
            'transactions' => $transactions,
        ]);
    }
}
