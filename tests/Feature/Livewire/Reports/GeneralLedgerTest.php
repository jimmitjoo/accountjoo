<?php

use App\Livewire\Reports\GeneralLedger;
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

    $this->bankAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning tjänster',
        'type' => 'revenue',
    ]);

    $this->expenseAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '5010',
        'name' => 'Lokalhyra',
        'type' => 'expense',
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
});

it('renders the general ledger component', function () {
    Livewire::test(GeneralLedger::class)
        ->assertStatus(200)
        ->assertSee('Huvudbok');
});

it('shows available accounts', function () {
    Livewire::test(GeneralLedger::class)
        ->assertSee('1930')
        ->assertSee('Företagskonto');
});

it('displays transactions for selected account', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Kundbetalning',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 12500,
        'credit' => 0,
        'description' => 'Faktura 1',
    ]);

    Livewire::test(GeneralLedger::class)
        ->set('accountId', $this->bankAccount->id)
        ->assertSee('Faktura 1')
        ->assertSee('12 500,00');
});

it('filters transactions by date range', function () {
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Januari',
    ]);

    Transaction::create([
        'voucher_id' => $voucher1->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 1000,
        'credit' => 0,
    ]);

    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
        'description' => 'Juni',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 2000,
        'credit' => 0,
    ]);

    Livewire::test(GeneralLedger::class)
        ->set('accountId', $this->bankAccount->id)
        ->set('dateFrom', '2024-06-01')
        ->set('dateTo', '2024-06-30')
        ->assertSee('Juni')
        ->assertDontSee('Januari');
});

it('calculates opening balance', function () {
    // Transaction before the period
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Ingående',
    ]);

    Transaction::create([
        'voucher_id' => $voucher1->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    // Transaction in the period
    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
        'description' => 'I period',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 10000,
        'credit' => 0,
    ]);

    Livewire::test(GeneralLedger::class)
        ->set('accountId', $this->bankAccount->id)
        ->set('dateFrom', '2024-06-01')
        ->set('dateTo', '2024-06-30')
        ->assertSet('openingBalance', 50000.0);
});

it('calculates closing balance', function () {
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

    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 10000,
        'credit' => 5000,
    ]);

    Livewire::test(GeneralLedger::class)
        ->set('accountId', $this->bankAccount->id)
        ->set('dateFrom', '2024-06-01')
        ->set('dateTo', '2024-06-30')
        ->assertSet('closingBalance', 55000.0); // 50000 + 10000 - 5000
});

it('shows period totals', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 10000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 5000,
        'credit' => 2000,
    ]);

    Livewire::test(GeneralLedger::class)
        ->set('accountId', $this->bankAccount->id)
        ->set('dateFrom', '2024-06-01')
        ->set('dateTo', '2024-06-30')
        ->assertSet('periodDebit', 15000.0)
        ->assertSet('periodCredit', 2000.0);
});

it('only shows transactions from current organization', function () {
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
        'description' => 'Hemlig transaktion',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $otherAccount->id,
        'debit' => 99999,
        'credit' => 0,
    ]);

    Livewire::test(GeneralLedger::class)
        ->set('accountId', $this->bankAccount->id)
        ->assertDontSee('Hemlig transaktion')
        ->assertDontSee('99 999');
});

it('handles accounts with no transactions', function () {
    Livewire::test(GeneralLedger::class)
        ->set('accountId', $this->bankAccount->id)
        ->assertSet('openingBalance', 0.0)
        ->assertSet('closingBalance', 0.0)
        ->assertSee('Inga transaktioner');
});
