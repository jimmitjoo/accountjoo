<?php

use App\Livewire\Reports\VatReport;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
    $this->user->organizations()->attach($this->organization);

    $this->fiscalYear = FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => 'Räkenskapsår 2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    // Create VAT accounts
    $this->vatAccounts = [
        '2610' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2610',
            'name' => 'Utgående moms 25%',
            'type' => 'liability',
        ]),
        '2620' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2620',
            'name' => 'Utgående moms 12%',
            'type' => 'liability',
        ]),
        '2630' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2630',
            'name' => 'Utgående moms 6%',
            'type' => 'liability',
        ]),
        '2640' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2640',
            'name' => 'Ingående moms',
            'type' => 'asset',
        ]),
    ];

    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3010',
        'name' => 'Försäljning',
        'type' => 'revenue',
    ]);

    $this->expenseAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '4010',
        'name' => 'Varuinköp',
        'type' => 'expense',
    ]);

    $this->bankAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Bankkonto',
        'type' => 'asset',
    ]);

    session(['current_organization_id' => $this->organization->id]);
    $this->actingAs($this->user);
});

it('renders the VAT report component', function () {
    Livewire::test(VatReport::class)
        ->assertStatus(200)
        ->assertSee('Momsrapport');
});

it('allows selecting period type', function () {
    Livewire::test(VatReport::class)
        ->assertSee('Månadsvis')
        ->assertSee('Kvartalsvis')
        ->set('periodType', 'quarterly')
        ->assertSet('periodType', 'quarterly');
});

it('shows available periods for selected year', function () {
    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->assertSee('Januari 2024')
        ->assertSee('December 2024');
});

it('shows quarterly periods', function () {
    Livewire::test(VatReport::class)
        ->set('periodType', 'quarterly')
        ->set('selectedYear', 2024)
        ->assertSee('Kvartal 1 2024')
        ->assertSee('Kvartal 4 2024');
});

it('generates VAT report for selected period', function () {
    // Create a sales voucher with 25% VAT
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->set('selectedPeriod', 0) // January
        ->call('generateReport')
        ->assertSet('reportGenerated', true)
        ->assertSee('2 500,00'); // Output VAT 25%
});

it('shows all VAT types in report', function () {
    // Sales with 25% VAT
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-10',
        'description' => 'Försäljning 25%',
    ]);

    $voucher1->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    // Sales with 12% VAT
    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-15',
        'description' => 'Försäljning 12%',
    ]);

    $voucher2->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 11200, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2620']->id, 'debit' => 0, 'credit' => 1200],
    ]);

    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->set('selectedPeriod', 0)
        ->call('generateReport')
        ->assertSee('Utgående moms 25%')
        ->assertSee('Utgående moms 12%')
        ->assertSee('Ingående moms');
});

it('shows VAT to pay or receive', function () {
    // Sales with 25% VAT
    $salesVoucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-10',
        'description' => 'Försäljning',
    ]);

    $salesVoucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    // Purchase with VAT
    $purchaseVoucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-15',
        'description' => 'Inköp',
    ]);

    $purchaseVoucher->transactions()->createMany([
        ['account_id' => $this->expenseAccount->id, 'debit' => 4000, 'credit' => 0],
        ['account_id' => $this->vatAccounts['2640']->id, 'debit' => 1000, 'credit' => 0],
        ['account_id' => $this->bankAccount->id, 'debit' => 0, 'credit' => 5000],
    ]);

    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->set('selectedPeriod', 0)
        ->call('generateReport')
        ->assertSee('Moms att betala')
        ->assertSee('1 500,00'); // 2500 - 1000
});

it('shows SKV4700 form data', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->set('selectedPeriod', 0)
        ->call('generateReport')
        ->assertSee('Ruta 05') // Sales base 25%
        ->assertSee('Ruta 10') // Output VAT 25%
        ->assertSee('Ruta 49'); // VAT to pay
});

it('shows empty state when no VAT transactions', function () {
    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->set('selectedPeriod', 0)
        ->call('generateReport')
        ->assertSee('Inga momstransaktioner');
});

it('resets report when period changes', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->set('selectedPeriod', 0)
        ->call('generateReport')
        ->assertSet('reportGenerated', true)
        ->set('selectedPeriod', 1) // Change to February
        ->assertSet('reportGenerated', false);
});

it('only includes transactions from selected organization', function () {
    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    $otherFiscalYear = FiscalYear::create([
        'organization_id' => $otherOrg->id,
        'name' => 'Räkenskapsår 2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);
    $otherVatAccount = Account::create([
        'organization_id' => $otherOrg->id,
        'number' => '2610',
        'name' => 'Utgående moms 25%',
        'type' => 'liability',
    ]);
    $otherBankAccount = Account::create([
        'organization_id' => $otherOrg->id,
        'number' => '1930',
        'name' => 'Bank',
        'type' => 'asset',
    ]);

    $voucher = Voucher::create([
        'organization_id' => $otherOrg->id,
        'fiscal_year_id' => $otherFiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Annan org försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $otherBankAccount->id, 'debit' => 125000, 'credit' => 0],
        ['account_id' => $otherVatAccount->id, 'debit' => 0, 'credit' => 25000],
    ]);

    Livewire::test(VatReport::class)
        ->set('periodType', 'monthly')
        ->set('selectedYear', 2024)
        ->set('selectedPeriod', 0)
        ->call('generateReport')
        ->assertDontSee('25 000,00');
});
