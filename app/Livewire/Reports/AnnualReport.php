<?php

namespace App\Livewire\Reports;

use App\Models\FiscalYear;
use App\Models\ManagementReport;
use App\Models\Organization;
use App\Services\AnnualReportService;
use Illuminate\Support\Facades\Session;
use Livewire\Component;

class AnnualReport extends Component
{
    public ?int $selectedFiscalYearId = null;
    public bool $fiscalYearLocked = false;

    public array $managementReport = [
        'business_description' => '',
        'significant_events' => '',
        'future_outlook' => '',
        'ownership_structure' => '',
        'number_of_employees' => null,
        'average_employees' => null,
        'profit_appropriation' => '',
        'other_disclosures' => '',
    ];

    public array $incomeStatement = [];
    public array $balanceSheet = [];
    public array $keyRatios = [];
    public array $companyInfo = [];

    public function mount(): void
    {
        $this->selectedFiscalYearId = Session::get('current_fiscal_year_id');
        $this->loadData();
    }

    public function updatedSelectedFiscalYearId(): void
    {
        $this->loadData();
    }

    protected function loadData(): void
    {
        $organization = $this->getOrganization();
        $fiscalYear = $this->getFiscalYear();

        if (!$organization || !$fiscalYear) {
            return;
        }

        $this->fiscalYearLocked = $fiscalYear->is_locked;

        $service = new AnnualReportService($organization, $fiscalYear);
        $this->incomeStatement = $service->getIncomeStatement();
        $this->balanceSheet = $service->getBalanceSheet();
        $this->keyRatios = $service->getKeyRatios();
        $this->companyInfo = $service->getCompanyInfo();

        $this->loadManagementReport($organization, $fiscalYear);
    }

    protected function loadManagementReport(Organization $organization, FiscalYear $fiscalYear): void
    {
        $report = ManagementReport::where('organization_id', $organization->id)
            ->where('fiscal_year_id', $fiscalYear->id)
            ->first();

        if ($report) {
            $this->managementReport = [
                'business_description' => $report->business_description ?? '',
                'significant_events' => $report->significant_events ?? '',
                'future_outlook' => $report->future_outlook ?? '',
                'ownership_structure' => $report->ownership_structure ?? '',
                'number_of_employees' => $report->number_of_employees,
                'average_employees' => $report->average_employees,
                'profit_appropriation' => $report->profit_appropriation ?? '',
                'other_disclosures' => $report->other_disclosures ?? '',
            ];
        } else {
            $this->managementReport = [
                'business_description' => '',
                'significant_events' => '',
                'future_outlook' => '',
                'ownership_structure' => '',
                'number_of_employees' => null,
                'average_employees' => null,
                'profit_appropriation' => '',
                'other_disclosures' => '',
            ];
        }
    }

    public function saveManagementReport(): void
    {
        $organization = $this->getOrganization();
        $fiscalYear = $this->getFiscalYear();

        if (!$organization || !$fiscalYear) {
            return;
        }

        if ($fiscalYear->is_locked) {
            $this->addError('locked', 'Räkenskapsåret är låst och kan inte ändras.');
            return;
        }

        ManagementReport::updateOrCreate(
            [
                'organization_id' => $organization->id,
                'fiscal_year_id' => $fiscalYear->id,
            ],
            $this->managementReport
        );

        session()->flash('message', 'Förvaltningsberättelsen har sparats.');
    }

    public function lockFiscalYear(): void
    {
        $fiscalYear = $this->getFiscalYear();

        if (!$fiscalYear) {
            return;
        }

        $fiscalYear->update(['is_locked' => true]);
        $this->fiscalYearLocked = true;

        session()->flash('message', 'Räkenskapsåret har låsts.');
    }

    protected function getOrganization(): ?Organization
    {
        return Organization::find(Session::get('current_organization_id'));
    }

    protected function getFiscalYear(): ?FiscalYear
    {
        return FiscalYear::find($this->selectedFiscalYearId);
    }

    public function getFiscalYearsProperty()
    {
        $organization = $this->getOrganization();

        if (!$organization) {
            return collect();
        }

        return FiscalYear::where('organization_id', $organization->id)
            ->orderBy('start_date', 'desc')
            ->get();
    }

    public function render()
    {
        return view('livewire.reports.annual-report')
            ->layout('layouts.app');
    }
}
