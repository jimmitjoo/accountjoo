<?php

namespace App\Livewire\Reports;

use App\Models\Transaction;
use Livewire\Component;

class IncomeStatement extends Component
{
    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public float $totalRevenue = 0;
    public float $totalExpenses = 0;
    public float $netResult = 0;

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

    public function render()
    {
        $organizationId = session('current_organization_id');

        $query = Transaction::query()
            ->whereHas('voucher', function ($q) use ($organizationId) {
                $q->where('organization_id', $organizationId);
                if ($this->dateFrom) {
                    $q->whereDate('date', '>=', $this->dateFrom);
                }
                if ($this->dateTo) {
                    $q->whereDate('date', '<=', $this->dateTo);
                }
            })
            ->with(['account', 'voucher']);

        $transactions = $query->get();

        // Group by account
        $accountTotals = $transactions->groupBy('account_id')->map(function ($group) {
            $account = $group->first()->account;
            $debit = $group->sum('debit');
            $credit = $group->sum('credit');

            return [
                'account' => $account,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $account->type === 'revenue' ? $credit - $debit : $debit - $credit,
            ];
        })->filter(function ($item) {
            return $item['balance'] != 0;
        });

        // Separate revenue and expense accounts
        $revenueAccounts = $accountTotals->filter(function ($item) {
            return $item['account']->type === 'revenue';
        })->sortBy(fn($item) => $item['account']->number);

        $expenseAccounts = $accountTotals->filter(function ($item) {
            return $item['account']->type === 'expense';
        })->sortBy(fn($item) => $item['account']->number);

        // Calculate totals
        $this->totalRevenue = $revenueAccounts->sum('balance');
        $this->totalExpenses = $expenseAccounts->sum('balance');
        $this->netResult = $this->totalRevenue - $this->totalExpenses;

        return view('livewire.reports.income-statement', [
            'revenueAccounts' => $revenueAccounts,
            'expenseAccounts' => $expenseAccounts,
        ]);
    }
}
