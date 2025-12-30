<?php

use App\Livewire\Reports\BalanceSheet;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Transaction;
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
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    // Asset accounts (1xxx)
    $this->bankAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $this->receivablesAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Kundfordringar',
        'type' => 'asset',
    ]);

    // Liability accounts (2xxx)
    $this->accountsPayable = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2440',
        'name' => 'Leverantörsskulder',
        'type' => 'liability',
    ]);

    $this->vatPayable = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2650',
        'name' => 'Utgående moms',
        'type' => 'liability',
    ]);

    // Equity accounts (2xxx)
    $this->shareCapital = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2081',
        'name' => 'Aktiekapital',
        'type' => 'equity',
    ]);

    $this->retainedEarnings = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2091',
        'name' => 'Balanserad vinst',
        'type' => 'equity',
    ]);

    // Revenue account for testing
    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning',
        'type' => 'revenue',
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
});

it('renders the balance sheet component', function () {
    Livewire::test(BalanceSheet::class)
        ->assertStatus(200)
        ->assertSee('Balansräkning');
});

it('shows asset accounts with debit balances', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 100000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 100000,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSee('1930')
        ->assertSee('Företagskonto')
        ->assertSee('100 000,00');
});

it('shows liability accounts with credit balances', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 0,
        'credit' => 25000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->accountsPayable->id,
        'debit' => 0,
        'credit' => 25000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSee('2440')
        ->assertSee('Leverantörsskulder')
        ->assertSee('25 000,00');
});

it('shows equity accounts with credit balances', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSee('2081')
        ->assertSee('Aktiekapital')
        ->assertSee('50 000,00');
});

it('calculates total assets', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 75000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->receivablesAccount->id,
        'debit' => 25000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 100000,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSet('totalAssets', 100000.0);
});

it('calculates total liabilities', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 0,
        'credit' => 35000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->accountsPayable->id,
        'debit' => 0,
        'credit' => 20000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->vatPayable->id,
        'debit' => 0,
        'credit' => 15000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 70000,
        'credit' => 0,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSet('totalLiabilities', 35000.0);
});

it('calculates total equity', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 75000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->retainedEarnings->id,
        'debit' => 0,
        'credit' => 25000,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSet('totalEquity', 75000.0);
});

it('includes current year result in equity', function () {
    // Create revenue transaction (profit)
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 100000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 100000,
    ]);

    // Share capital
    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-01',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSet('currentYearResult', 100000.0)
        ->assertSet('totalEquity', 150000.0); // 50000 share capital + 100000 profit
});

it('filters by date', function () {
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher1->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher1->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 30000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->retainedEarnings->id,
        'debit' => 0,
        'credit' => 30000,
    ]);

    // Only January should be included
    Livewire::test(BalanceSheet::class)
        ->set('asOfDate', '2024-01-31')
        ->assertSet('totalAssets', 50000.0);
});

it('only includes data from current organization', function () {
    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    $otherFiscalYear = FiscalYear::create([
        'organization_id' => $otherOrg->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);
    $otherAccount = Account::create([
        'organization_id' => $otherOrg->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $voucher = Voucher::create([
        'organization_id' => $otherOrg->id,
        'fiscal_year_id' => $otherFiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $otherAccount->id,
        'debit' => 999999,
        'credit' => 0,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertDontSee('999 999');
});

it('shows empty state when no transactions', function () {
    Livewire::test(BalanceSheet::class)
        ->assertSee('Inga transaktioner');
});

it('verifies balance equation (Assets = Liabilities + Equity)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    // Assets
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 150000,
        'credit' => 0,
    ]);

    // Liabilities
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->accountsPayable->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    // Equity
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 100000,
    ]);

    $component = Livewire::test(BalanceSheet::class);

    $totalAssets = $component->get('totalAssets');
    $totalLiabilities = $component->get('totalLiabilities');
    $totalEquity = $component->get('totalEquity');

    expect($totalAssets)->toBe($totalLiabilities + $totalEquity);
});

it('groups accounts by type with headers', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 100000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->accountsPayable->id,
        'debit' => 0,
        'credit' => 25000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->shareCapital->id,
        'debit' => 0,
        'credit' => 75000,
    ]);

    Livewire::test(BalanceSheet::class)
        ->assertSee('Tillgångar')
        ->assertSee('Skulder')
        ->assertSee('Eget kapital');
});
