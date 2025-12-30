<?php

namespace App\Livewire\Settings;

use App\Models\FiscalYear;
use App\Models\Organization;
use Database\Seeders\BasAccountSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Component;

class OrganizationSettings extends Component
{
    public ?int $selectedOrganizationId = null;
    public bool $showCreateForm = false;
    public bool $showEditForm = false;
    public bool $showFiscalYearForm = false;

    // Organization form
    public string $name = '';
    public string $orgNumber = '';
    public string $vatPeriod = 'quarterly';

    // Fiscal year form
    public string $fiscalYearName = '';
    public string $fiscalYearStart = '';
    public string $fiscalYearEnd = '';

    public string $successMessage = '';
    public string $errorMessage = '';

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'orgNumber' => ['required', 'string', 'regex:/^\d{6}-\d{4}$/'],
            'vatPeriod' => 'required|in:monthly,quarterly,yearly',
        ];
    }

    protected array $messages = [
        'name.required' => 'Företagsnamn är obligatoriskt',
        'orgNumber.required' => 'Organisationsnummer är obligatoriskt',
        'orgNumber.regex' => 'Organisationsnummer måste vara i formatet XXXXXX-XXXX',
    ];

    public function mount(): void
    {
        $this->selectedOrganizationId = Session::get('current_organization_id');

        // If no organization selected but user has organizations, select the first one
        if (!$this->selectedOrganizationId) {
            $firstOrg = Auth::user()->organizations()->first();
            if ($firstOrg) {
                $this->selectOrganization($firstOrg->id);
            }
        }
    }

    public function getOrganizationsProperty()
    {
        return Auth::user()->organizations()->orderBy('name')->get();
    }

    public function getCurrentOrganizationProperty(): ?Organization
    {
        if (!$this->selectedOrganizationId) {
            return null;
        }

        return Organization::with(['fiscalYears' => function ($q) {
            $q->orderBy('start_date', 'desc');
        }, 'accounts'])->find($this->selectedOrganizationId);
    }

    public function selectOrganization(int $id): void
    {
        $org = Auth::user()->organizations()->find($id);

        if ($org) {
            $this->selectedOrganizationId = $id;
            Session::put('current_organization_id', $id);

            // Also set current fiscal year to the latest one
            $latestFiscalYear = $org->fiscalYears()->orderBy('start_date', 'desc')->first();
            if ($latestFiscalYear) {
                Session::put('current_fiscal_year_id', $latestFiscalYear->id);
            }

            $this->successMessage = "Valt företag: {$org->name}";
        }
    }

    public function openCreateForm(): void
    {
        $this->resetForm();
        $this->showCreateForm = true;
        $this->showEditForm = false;
    }

    public function openEditForm(): void
    {
        if (!$this->currentOrganization) {
            return;
        }

        $this->name = $this->currentOrganization->name;
        $this->orgNumber = $this->currentOrganization->org_number;
        $this->vatPeriod = $this->currentOrganization->vat_period ?? 'quarterly';

        $this->showEditForm = true;
        $this->showCreateForm = false;
    }

    public function createOrganization(): void
    {
        $this->validate();

        $org = Organization::create([
            'name' => $this->name,
            'org_number' => $this->orgNumber,
            'vat_period' => $this->vatPeriod,
        ]);

        Auth::user()->organizations()->attach($org);

        $this->selectOrganization($org->id);
        $this->showCreateForm = false;
        $this->resetForm();

        $this->successMessage = "Företaget '{$org->name}' har skapats!";
    }

    public function updateOrganization(): void
    {
        $this->validate();

        if (!$this->currentOrganization) {
            return;
        }

        $this->currentOrganization->update([
            'name' => $this->name,
            'org_number' => $this->orgNumber,
            'vat_period' => $this->vatPeriod,
        ]);

        $this->showEditForm = false;
        $this->resetForm();

        $this->successMessage = 'Företaget har uppdaterats!';
    }

    public function openFiscalYearForm(): void
    {
        $this->fiscalYearName = '';
        $this->fiscalYearStart = '';
        $this->fiscalYearEnd = '';

        // Default to current year
        $year = date('Y');
        $this->fiscalYearName = "Räkenskapsår {$year}";
        $this->fiscalYearStart = "{$year}-01-01";
        $this->fiscalYearEnd = "{$year}-12-31";

        $this->showFiscalYearForm = true;
    }

    public function createFiscalYear(): void
    {
        $this->validate([
            'fiscalYearName' => 'required|string|max:255',
            'fiscalYearStart' => 'required|date',
            'fiscalYearEnd' => 'required|date|after:fiscalYearStart',
        ], [
            'fiscalYearName.required' => 'Namn på räkenskapsår är obligatoriskt',
            'fiscalYearStart.required' => 'Startdatum är obligatoriskt',
            'fiscalYearEnd.required' => 'Slutdatum är obligatoriskt',
            'fiscalYearEnd.after' => 'Slutdatum måste vara efter startdatum',
        ]);

        if (!$this->currentOrganization) {
            return;
        }

        $fiscalYear = FiscalYear::create([
            'organization_id' => $this->currentOrganization->id,
            'name' => $this->fiscalYearName,
            'start_date' => $this->fiscalYearStart,
            'end_date' => $this->fiscalYearEnd,
        ]);

        Session::put('current_fiscal_year_id', $fiscalYear->id);

        $this->showFiscalYearForm = false;
        $this->successMessage = "Räkenskapsåret '{$fiscalYear->name}' har skapats!";
    }

    public function selectFiscalYear(int $id): void
    {
        $fiscalYear = FiscalYear::where('organization_id', $this->selectedOrganizationId)->find($id);

        if ($fiscalYear) {
            Session::put('current_fiscal_year_id', $fiscalYear->id);
            $this->successMessage = "Valt räkenskapsår: {$fiscalYear->name}";
        }
    }

    public function seedAccounts(): void
    {
        if (!$this->currentOrganization) {
            $this->errorMessage = 'Välj eller skapa ett företag först.';
            return;
        }

        // Check if accounts already exist
        if ($this->currentOrganization->accounts()->count() > 0) {
            $this->errorMessage = 'Kontoplanen är redan skapad för detta företag.';
            return;
        }

        $seeder = new BasAccountSeeder();
        $seeder->seedForOrganization($this->currentOrganization);

        $this->successMessage = 'BAS-kontoplanen har skapats med ' . $this->currentOrganization->accounts()->count() . ' konton!';
    }

    protected function resetForm(): void
    {
        $this->name = '';
        $this->orgNumber = '';
        $this->vatPeriod = 'quarterly';
    }

    public function render()
    {
        return view('livewire.settings.organization-settings')
            ->layout('layouts.app');
    }
}
