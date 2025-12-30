<?php

namespace App\Livewire\Reports;

use App\Models\Transaction;
use Livewire\Component;

class BalanceSheet extends Component
{
    public ?string $asOfDate = null;

    public float $totalAssets = 0;
    public float $totalLiabilities = 0;
    public float $totalEquity = 0;
    public float $currentYearResult = 0;

    public function mount()
    {
        $fiscalYearId = session('current_fiscal_year_id');
        if ($fiscalYearId) {
            $fiscalYear = \App\Models\FiscalYear::find($fiscalYearId);
            if ($fiscalYear) {
                $this->asOfDate = $fiscalYear->end_date->format('Y-m-d');
            }
        }
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $query = Transaction::query()
            ->whereHas('voucher', function ($q) use ($organizationId) {
                $q->where('organization_id', $organizationId);
                if ($this->asOfDate) {
                    $q->whereDate('date', '<=', $this->asOfDate);
                }
            })
            ->with(['account', 'voucher']);

        $transactions = $query->get();

        // Group by account
        $accountTotals = $transactions->groupBy('account_id')->map(function ($group) {
            $account = $group->first()->account;
            $debit = $group->sum('debit');
            $credit = $group->sum('credit');

            // Calculate balance based on account type
            // Assets: debit increases, credit decreases (normal balance is debit)
            // Liabilities/Equity/Revenue: credit increases, debit decreases (normal balance is credit)
            // Expenses: debit increases, credit decreases (normal balance is debit)
            $balance = match ($account->type) {
                'asset', 'expense' => $debit - $credit,
                'liability', 'equity', 'revenue' => $credit - $debit,
                default => 0,
            };

            return [
                'account' => $account,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $balance,
            ];
        })->filter(function ($item) {
            return $item['balance'] != 0;
        });

        // Separate by account type
        $assetAccounts = $accountTotals->filter(function ($item) {
            return $item['account']->type === 'asset';
        })->sortBy(fn($item) => $item['account']->number);

        $liabilityAccounts = $accountTotals->filter(function ($item) {
            return $item['account']->type === 'liability';
        })->sortBy(fn($item) => $item['account']->number);

        $equityAccounts = $accountTotals->filter(function ($item) {
            return $item['account']->type === 'equity';
        })->sortBy(fn($item) => $item['account']->number);

        // Calculate current year result (revenue - expenses)
        $revenueTotal = $accountTotals->filter(fn($item) => $item['account']->type === 'revenue')->sum('balance');
        $expenseTotal = $accountTotals->filter(fn($item) => $item['account']->type === 'expense')->sum('balance');
        $this->currentYearResult = $revenueTotal - $expenseTotal;

        // Calculate totals
        $this->totalAssets = $assetAccounts->sum('balance');
        $this->totalLiabilities = $liabilityAccounts->sum('balance');
        $this->totalEquity = $equityAccounts->sum('balance') + $this->currentYearResult;

        return view('livewire.reports.balance-sheet', [
            'assetAccounts' => $assetAccounts,
            'liabilityAccounts' => $liabilityAccounts,
            'equityAccounts' => $equityAccounts,
        ]);
    }
}
