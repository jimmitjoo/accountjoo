<?php

namespace App\Livewire\Reports;

use App\Models\Voucher;
use Livewire\Component;

class Journal extends Component
{
    public ?string $dateFrom = null;
    public ?string $dateTo = null;

    public float $totalDebit = 0;
    public float $totalCredit = 0;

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

        $query = Voucher::where('organization_id', $organizationId)
            ->with(['transactions.account'])
            ->orderBy('date')
            ->orderBy('voucher_number');

        if ($this->dateFrom) {
            $query->whereDate('date', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('date', '<=', $this->dateTo);
        }

        $vouchers = $query->get();

        $this->totalDebit = $vouchers->flatMap->transactions->sum('debit');
        $this->totalCredit = $vouchers->flatMap->transactions->sum('credit');

        return view('livewire.reports.journal', [
            'vouchers' => $vouchers,
        ]);
    }
}
