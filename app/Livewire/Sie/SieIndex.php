<?php

namespace App\Livewire\Sie;

use App\Models\FiscalYear;
use App\Models\Organization;
use App\Services\SieExportService;
use App\Services\SieImportService;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;

class SieIndex extends Component
{
    use WithFileUploads;

    public ?int $selectedFiscalYearId = null;
    public string $exportType = 'sie4';
    public $importFile;
    public bool $previewMode = false;
    public array $previewData = [];
    public bool $importCompleted = false;
    public array $importStats = [];

    protected $rules = [
        'selectedFiscalYearId' => 'required|exists:fiscal_years,id',
        'importFile' => 'required|file',
    ];

    protected $messages = [
        'selectedFiscalYearId.required' => 'Välj ett räkenskapsår',
        'importFile.required' => 'Välj en SIE-fil',
    ];

    public function mount(): void
    {
        $organization = $this->getOrganization();

        if ($organization) {
            $latestFiscalYear = FiscalYear::where('organization_id', $organization->id)
                ->orderBy('start_date', 'desc')
                ->first();

            if ($latestFiscalYear) {
                $this->selectedFiscalYearId = $latestFiscalYear->id;
            }
        }
    }

    public function export()
    {
        $this->validate([
            'selectedFiscalYearId' => 'required|exists:fiscal_years,id',
        ]);

        $organization = $this->getOrganization();
        $fiscalYear = FiscalYear::find($this->selectedFiscalYearId);

        if (!$organization || !$fiscalYear) {
            return;
        }

        $service = new SieExportService($organization, $fiscalYear);

        $content = match ($this->exportType) {
            'sie1' => $service->exportSie1(),
            'sie2' => $service->exportSie2(),
            default => $service->exportSie4(),
        };

        $filename = strtolower($organization->name);
        $filename = preg_replace('/[^a-z0-9]/', '_', $filename);
        $filename .= '_' . $this->exportType . '_' . $fiscalYear->start_date->format('Y') . '.se';

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    public function preview(): void
    {
        $this->validate([
            'importFile' => 'required|file',
        ]);

        $organization = $this->getOrganization();

        if (!$organization) {
            return;
        }

        $content = file_get_contents($this->importFile->getRealPath());

        try {
            $service = new SieImportService($organization);
            $this->previewData = $service->parse($content);

            // Validate it's a valid SIE format
            if (empty($this->previewData['accounts']) && empty($this->previewData['vouchers'])) {
                $this->addError('importFile', 'Filen innehåller ingen data att importera');
                return;
            }

            $this->previewMode = true;
        } catch (InvalidArgumentException $e) {
            $this->addError('importFile', 'Ogiltig SIE-fil: ' . $e->getMessage());
        }
    }

    public function confirmImport(): void
    {
        $organization = $this->getOrganization();

        if (!$organization) {
            return;
        }

        $content = file_get_contents($this->importFile->getRealPath());

        try {
            $service = new SieImportService($organization);
            $this->importStats = $service->import($content);
            $this->importCompleted = true;
            $this->previewMode = false;
        } catch (InvalidArgumentException $e) {
            $this->addError('importFile', 'Import misslyckades: ' . $e->getMessage());
        }
    }

    public function cancelImport(): void
    {
        $this->previewMode = false;
        $this->previewData = [];
        $this->importFile = null;
    }

    public function resetImport(): void
    {
        $this->importCompleted = false;
        $this->importStats = [];
        $this->previewData = [];
        $this->importFile = null;
    }

    protected function getOrganization(): ?Organization
    {
        return Organization::find(Session::get('current_organization_id'));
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
        return view('livewire.sie.sie-index')
            ->layout('layouts.app');
    }
}
