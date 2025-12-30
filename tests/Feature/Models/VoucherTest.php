<?php

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Transaction;
use App\Models\Voucher;

beforeEach(function () {
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);

    $this->fiscalYear = FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    $this->cashAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1910',
        'name' => 'Kassa',
        'type' => 'asset',
    ]);

    $this->salesAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3001',
        'name' => 'Försäljning',
        'type' => 'revenue',
        'vat_code' => '25',
    ]);

    $this->vatAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2611',
        'name' => 'Utgående moms 25%',
        'type' => 'liability',
    ]);
});

test('voucher can be created with required fields', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Kontantförsäljning',
    ]);

    expect($voucher)->toBeInstanceOf(Voucher::class);
    expect($voucher->voucher_number)->toBe(1);
    expect($voucher->date->format('Y-m-d'))->toBe('2024-01-15');
    expect($voucher->description)->toBe('Kontantförsäljning');
});

test('voucher belongs to organization and fiscal year', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test',
    ]);

    expect($voucher->organization)->toBeInstanceOf(Organization::class);
    expect($voucher->fiscalYear)->toBeInstanceOf(FiscalYear::class);
});

test('voucher has many transactions', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Kontantförsäljning',
    ]);

    // Debit cash 1250, Credit sales 1000, Credit VAT 250
    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->cashAccount->id,
        'debit' => 1250,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->salesAccount->id,
        'debit' => 0,
        'credit' => 1000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->vatAccount->id,
        'debit' => 0,
        'credit' => 250,
    ]);

    expect($voucher->transactions)->toHaveCount(3);
});

test('voucher total debit equals total credit', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Kontantförsäljning',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->cashAccount->id,
        'debit' => 1250,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->salesAccount->id,
        'debit' => 0,
        'credit' => 1000,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->vatAccount->id,
        'debit' => 0,
        'credit' => 250,
    ]);

    expect($voucher->totalDebit())->toBe(1250.0);
    expect($voucher->totalCredit())->toBe(1250.0);
    expect($voucher->isBalanced())->toBeTrue();
});

test('voucher is not balanced when debit does not equal credit', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Obalanserat',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->cashAccount->id,
        'debit' => 1000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->salesAccount->id,
        'debit' => 0,
        'credit' => 500,
    ]);

    expect($voucher->isBalanced())->toBeFalse();
});

test('fiscal year has many vouchers', function () {
    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Verifikat 1',
    ]);

    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-16',
        'description' => 'Verifikat 2',
    ]);

    expect($this->fiscalYear->vouchers)->toHaveCount(2);
});

test('transaction belongs to voucher and account', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test',
    ]);

    $transaction = Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->cashAccount->id,
        'debit' => 1000,
        'credit' => 0,
    ]);

    expect($transaction->voucher)->toBeInstanceOf(Voucher::class);
    expect($transaction->account)->toBeInstanceOf(Account::class);
});

test('transaction can have description', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test',
    ]);

    $transaction = Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $this->cashAccount->id,
        'debit' => 1000,
        'credit' => 0,
        'description' => 'Inbetalning från kund',
    ]);

    expect($transaction->description)->toBe('Inbetalning från kund');
});
