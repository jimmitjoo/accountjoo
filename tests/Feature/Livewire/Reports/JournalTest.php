<?php

use App\Livewire\Reports\Journal;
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

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
});

it('renders the journal component', function () {
    Livewire::test(Journal::class)
        ->assertStatus(200)
        ->assertSee('Dagbok');
});

it('displays vouchers with transactions', function () {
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
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 12500,
    ]);

    Livewire::test(Journal::class)
        ->assertSee('Kundbetalning')
        ->assertSee('1930')
        ->assertSee('3011')
        ->assertSee('12 500,00');
});

it('displays vouchers in date order', function () {
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Juni verifikat',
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
        'date' => '2024-01-10',
        'description' => 'Januari verifikat',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $this->bankAccount->id,
        'debit' => 2000,
        'credit' => 0,
    ]);

    $component = Livewire::test(Journal::class);

    $html = $component->html();
    $januariPos = strpos($html, 'Januari verifikat');
    $juniPos = strpos($html, 'Juni verifikat');

    expect($januariPos)->toBeLessThan($juniPos);
});

it('filters vouchers by date range', function () {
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

    Livewire::test(Journal::class)
        ->set('dateFrom', '2024-06-01')
        ->set('dateTo', '2024-06-30')
        ->assertSee('Juni')
        ->assertDontSee('Januari');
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
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 10000,
    ]);

    Livewire::test(Journal::class)
        ->assertSet('totalDebit', 10000.0)
        ->assertSet('totalCredit', 10000.0);
});

it('only shows vouchers from current organization', function () {
    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    $otherFiscalYear = FiscalYear::create([
        'organization_id' => $otherOrg->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    $voucher = Voucher::create([
        'organization_id' => $otherOrg->id,
        'fiscal_year_id' => $otherFiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Hemligt verifikat',
    ]);

    Livewire::test(Journal::class)
        ->assertDontSee('Hemligt verifikat');
});

it('shows empty state when no vouchers', function () {
    Livewire::test(Journal::class)
        ->assertSee('Inga verifikat');
});
