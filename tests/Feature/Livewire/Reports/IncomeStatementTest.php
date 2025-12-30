<?php

use App\Livewire\Reports\IncomeStatement;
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

    // Revenue accounts (3xxx)
    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning tjänster',
        'type' => 'revenue',
    ]);

    $this->otherRevenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3740',
        'name' => 'Öres- och kronutjämning',
        'type' => 'revenue',
    ]);

    // Expense accounts (4xxx-8xxx)
    $this->expenseAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '5010',
        'name' => 'Lokalhyra',
        'type' => 'expense',
    ]);

    $this->salaryAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '7010',
        'name' => 'Löner till tjänstemän',
        'type' => 'expense',
    ]);

    // Asset account (for balancing)
    $this->bankAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
});

it('renders the income statement component', function () {
    Livewire::test(IncomeStatement::class)
        ->assertStatus(200)
        ->assertSee('Resultaträkning');
});

it('shows revenue accounts with credit totals', function () {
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
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSee('3011')
        ->assertSee('Försäljning tjänster')
        ->assertSee('50 000,00');
});

it('shows expense accounts with debit totals', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->expenseAccount->id,
        'debit' => 15000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 0,
        'credit' => 15000,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSee('5010')
        ->assertSee('Lokalhyra')
        ->assertSee('15 000,00');
});

it('calculates total revenue', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->otherRevenueAccount->id,
        'debit' => 0,
        'credit' => 5000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 55000,
        'credit' => 0,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSet('totalRevenue', 55000.0);
});

it('calculates total expenses', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->expenseAccount->id,
        'debit' => 15000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->salaryAccount->id,
        'debit' => 30000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 0,
        'credit' => 45000,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSet('totalExpenses', 45000.0);
});

it('calculates net result (profit)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    // Revenue
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 100000,
    ]);

    // Expense
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->expenseAccount->id,
        'debit' => 30000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 70000,
        'credit' => 0,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSet('netResult', 70000.0);
});

it('calculates net result (loss)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    // Revenue
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 20000,
    ]);

    // Expense
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->expenseAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 0,
        'credit' => 20000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSet('netResult', -30000.0);
});

it('filters by date range', function () {
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher1->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 10000,
    ]);

    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 25000,
    ]);

    // Only June should be included
    Livewire::test(IncomeStatement::class)
        ->set('dateFrom', '2024-06-01')
        ->set('dateTo', '2024-06-30')
        ->assertSet('totalRevenue', 25000.0);
});

it('only shows accounts with transactions', function () {
    // Create a voucher with only one revenue account
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 50000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSee('3011')
        ->assertDontSee('3740'); // No transactions on this account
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
        'number' => '3011',
        'name' => 'Försäljning',
        'type' => 'revenue',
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
        'debit' => 0,
        'credit' => 999999,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertDontSee('999 999');
});

it('shows empty state when no transactions', function () {
    Livewire::test(IncomeStatement::class)
        ->assertSee('Inga transaktioner');
});

it('groups accounts by type with subtotals', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
    ]);

    // Revenue
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 100000,
    ]);

    // Expenses
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->expenseAccount->id,
        'debit' => 20000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->salaryAccount->id,
        'debit' => 30000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 50000,
        'credit' => 0,
    ]);

    Livewire::test(IncomeStatement::class)
        ->assertSee('Intäkter')
        ->assertSee('Kostnader')
        ->assertSee('Resultat');
});
