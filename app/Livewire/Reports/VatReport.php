<?php

namespace App\Livewire\Reports;

use App\Models\Organization;
use App\Services\VatReportService;
use Illuminate\Support\Facades\Session;
use Livewire\Component;

class VatReport extends Component
{
    public string $periodType = 'monthly';
    public int $selectedYear;
    public ?int $selectedPeriod = null;
    public bool $reportGenerated = false;

    public array $report = [];
    public array $skv4700 = [];
    public array $periods = [];

    public function mount(): void
    {
        $this->selectedYear = (int) date('Y');
        $this->updatePeriods();
    }

    public function updatedPeriodType(): void
    {
        $this->selectedPeriod = null;
        $this->reportGenerated = false;
        $this->updatePeriods();
    }

    public function updatedSelectedYear(): void
    {
        $this->selectedPeriod = null;
        $this->reportGenerated = false;
        $this->updatePeriods();
    }

    public function updatedSelectedPeriod(): void
    {
        $this->reportGenerated = false;
    }

    public function generateReport(): void
    {
        $organization = $this->getOrganization();

        if (!$organization || $this->selectedPeriod === null) {
            return;
        }

        $service = new VatReportService($organization);
        $period = $this->periods[$this->selectedPeriod] ?? null;

        if (!$period) {
            return;
        }

        $this->report = $service->calculate($period['start'], $period['end']);
        $this->skv4700 = $service->generateSkv4700($period['start'], $period['end']);
        $this->reportGenerated = true;
    }

    protected function updatePeriods(): void
    {
        $organization = $this->getOrganization();

        if (!$organization) {
            $this->periods = [];
            return;
        }

        $service = new VatReportService($organization);
        $this->periods = $service->getAvailablePeriods($this->selectedYear, $this->periodType);
    }

    protected function getOrganization(): ?Organization
    {
        return Organization::find(Session::get('current_organization_id'));
    }

    public function render()
    {
        return view('livewire.reports.vat-report')
            ->layout('layouts.app');
    }
}
