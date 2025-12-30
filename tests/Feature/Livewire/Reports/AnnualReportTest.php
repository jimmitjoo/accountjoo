<?php

use App\Livewire\Reports\AnnualReport;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\ManagementReport;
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

    // Create standard accounts
    $this->accounts = [
        '1930' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '1930',
            'name' => 'Företagskonto',
            'type' => 'asset',
        ]),
        '2081' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2081',
            'name' => 'Aktiekapital',
            'type' => 'equity',
        ]),
        '3010' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '3010',
            'name' => 'Försäljning',
            'type' => 'revenue',
        ]),
        '5010' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '5010',
            'name' => 'Lokalhyra',
            'type' => 'expense',
        ]),
    ];

    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
    $this->actingAs($this->user);
});

it('renders the annual report component', function () {
    Livewire::test(AnnualReport::class)
        ->assertStatus(200)
        ->assertSee('Årsredovisning');
});

it('shows fiscal year selection', function () {
    Livewire::test(AnnualReport::class)
        ->assertSee('Räkenskapsår 2024');
});

it('shows income statement section', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 100000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 100000],
    ]);

    Livewire::test(AnnualReport::class)
        ->assertSee('Resultaträkning')
        ->assertSee('Nettoomsättning')
        ->assertSee('100 000');
});

it('shows balance sheet section', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-01',
        'description' => 'Aktiekapital',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 25000, 'credit' => 0],
        ['account_id' => $this->accounts['2081']->id, 'debit' => 0, 'credit' => 25000],
    ]);

    Livewire::test(AnnualReport::class)
        ->assertSee('Balansräkning')
        ->assertSee('Tillgångar')
        ->assertSee('Eget kapital')
        ->assertSee('25 000');
});

it('shows management report section', function () {
    Livewire::test(AnnualReport::class)
        ->assertSee('Förvaltningsberättelse');
});

it('can edit management report', function () {
    Livewire::test(AnnualReport::class)
        ->set('managementReport.business_description', 'Bolaget bedriver konsultverksamhet')
        ->set('managementReport.number_of_employees', 5)
        ->call('saveManagementReport')
        ->assertHasNoErrors();

    expect(ManagementReport::where('fiscal_year_id', $this->fiscalYear->id)->first())
        ->business_description->toBe('Bolaget bedriver konsultverksamhet')
        ->number_of_employees->toBe(5);
});

it('loads existing management report', function () {
    ManagementReport::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'business_description' => 'Existing description',
        'number_of_employees' => 10,
    ]);

    Livewire::test(AnnualReport::class)
        ->assertSet('managementReport.business_description', 'Existing description')
        ->assertSet('managementReport.number_of_employees', 10);
});

it('shows key ratios', function () {
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-01',
        'description' => 'Aktiekapital',
    ]);

    $voucher1->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 50000, 'credit' => 0],
        ['account_id' => $this->accounts['2081']->id, 'debit' => 0, 'credit' => 50000],
    ]);

    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
        'description' => 'Försäljning',
    ]);

    $voucher2->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 100000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 100000],
    ]);

    Livewire::test(AnnualReport::class)
        ->assertSee('Nyckeltal')
        ->assertSee('Vinstmarginal')
        ->assertSee('Soliditet');
});

it('can lock fiscal year', function () {
    Livewire::test(AnnualReport::class)
        ->call('lockFiscalYear')
        ->assertSet('fiscalYearLocked', true);

    expect($this->fiscalYear->fresh()->is_locked)->toBeTrue();
});

it('shows locked state', function () {
    $this->fiscalYear->update(['is_locked' => true]);

    Livewire::test(AnnualReport::class)
        ->assertSet('fiscalYearLocked', true)
        ->assertSee('Låst');
});

it('prevents editing management report when locked', function () {
    $this->fiscalYear->update(['is_locked' => true]);

    Livewire::test(AnnualReport::class)
        ->set('managementReport.business_description', 'New description')
        ->call('saveManagementReport')
        ->assertHasErrors(['locked']);
});

it('only includes data from current organization', function () {
    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    $otherFiscalYear = FiscalYear::create([
        'organization_id' => $otherOrg->id,
        'name' => 'Räkenskapsår 2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);
    $otherAccount = Account::create([
        'organization_id' => $otherOrg->id,
        'number' => '3010',
        'name' => 'Försäljning',
        'type' => 'revenue',
    ]);
    $otherBank = Account::create([
        'organization_id' => $otherOrg->id,
        'number' => '1930',
        'name' => 'Bank',
        'type' => 'asset',
    ]);

    $voucher = Voucher::create([
        'organization_id' => $otherOrg->id,
        'fiscal_year_id' => $otherFiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Other org sale',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $otherBank->id, 'debit' => 999999, 'credit' => 0],
        ['account_id' => $otherAccount->id, 'debit' => 0, 'credit' => 999999],
    ]);

    Livewire::test(AnnualReport::class)
        ->assertDontSee('999 999');
});
