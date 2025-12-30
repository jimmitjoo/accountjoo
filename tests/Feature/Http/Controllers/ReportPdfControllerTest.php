<?php

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;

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

it('exports journal as pdf', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Test voucher',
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

    $response = $this->get(route('reports.journal.pdf', [
        'dateFrom' => '2024-01-01',
        'dateTo' => '2024-12-31',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
});

it('exports income statement as pdf', function () {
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

    $response = $this->get(route('reports.income-statement.pdf', [
        'dateFrom' => '2024-01-01',
        'dateTo' => '2024-12-31',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
});

it('exports balance sheet as pdf', function () {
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

    $equityAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2081',
        'name' => 'Aktiekapital',
        'type' => 'equity',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $equityAccount->id,
        'debit' => 0,
        'credit' => 100000,
    ]);

    $response = $this->get(route('reports.balance-sheet.pdf', [
        'asOfDate' => '2024-12-31',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
});

it('exports general ledger as pdf', function () {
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
        'description' => 'Test transaction',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->revenueAccount->id,
        'debit' => 0,
        'credit' => 10000,
    ]);

    $response = $this->get(route('reports.general-ledger.pdf', [
        'accountId' => $this->bankAccount->id,
        'dateFrom' => '2024-01-01',
        'dateTo' => '2024-12-31',
    ]));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
});

it('requires authentication for pdf export', function () {
    auth()->logout();

    $response = $this->get(route('reports.journal.pdf'));

    $response->assertRedirect(route('login'));
});
