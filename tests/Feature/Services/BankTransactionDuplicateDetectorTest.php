<?php

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use App\Services\BankTransactionDuplicateDetector;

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
});

it('detects duplicate when same date and amount exists', function () {
    $today = now()->format('Y-m-d');

    // Create an existing voucher
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => $today,
        'description' => 'Inbetalning från kund',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->bankAccount->id,
        'debit' => 5000,
        'credit' => 0,
    ]);
    $voucher->transactions()->create([
        'account_id' => $this->receivablesAccount->id,
        'debit' => 0,
        'credit' => 5000,
    ]);

    $detector = new BankTransactionDuplicateDetector($this->organization);

    $transaction = [
        'date' => $today,
        'amount' => 5000,
        'description' => 'BG inbetalning',
    ];

    $duplicate = $detector->checkForDuplicate($transaction);

    expect($duplicate)->not->toBeNull();
    expect($duplicate['voucher_id'])->toBe($voucher->id);
    expect($duplicate['voucher_number'])->toBe(1);
    expect($duplicate['confidence'])->toBeGreaterThanOrEqual(80);
});

it('detects duplicate within one day difference', function () {
    $yesterday = now()->subDay()->format('Y-m-d');
    $today = now()->format('Y-m-d');

    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => $yesterday,
        'description' => 'Inbetalning',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->bankAccount->id,
        'debit' => 3000,
        'credit' => 0,
    ]);

    $detector = new BankTransactionDuplicateDetector($this->organization);

    // Transaction one day later
    $transaction = [
        'date' => $today,
        'amount' => 3000,
        'description' => 'Inbetalning',
    ];

    $duplicate = $detector->checkForDuplicate($transaction);

    expect($duplicate)->not->toBeNull();
});

it('does not flag as duplicate when amount differs', function () {
    $today = now()->format('Y-m-d');

    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => $today,
        'description' => 'Inbetalning',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->bankAccount->id,
        'debit' => 5000,
        'credit' => 0,
    ]);

    $detector = new BankTransactionDuplicateDetector($this->organization);

    $transaction = [
        'date' => $today,
        'amount' => 6000, // Different amount
        'description' => 'Inbetalning',
    ];

    $duplicate = $detector->checkForDuplicate($transaction);

    expect($duplicate)->toBeNull();
});

it('does not flag as duplicate when date differs by more than one day', function () {
    $today = now()->format('Y-m-d');
    $fiveDaysLater = now()->addDays(5)->format('Y-m-d');

    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => $today,
        'description' => 'Inbetalning',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->bankAccount->id,
        'debit' => 5000,
        'credit' => 0,
    ]);

    $detector = new BankTransactionDuplicateDetector($this->organization);

    $transaction = [
        'date' => $fiveDaysLater, // 5 days later
        'amount' => 5000,
        'description' => 'Inbetalning',
    ];

    $duplicate = $detector->checkForDuplicate($transaction);

    expect($duplicate)->toBeNull();
});

it('checks multiple transactions at once', function () {
    $today = now()->format('Y-m-d');
    $fiveDaysLater = now()->addDays(5)->format('Y-m-d');

    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => $today,
        'description' => 'Inbetalning',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->bankAccount->id,
        'debit' => 5000,
        'credit' => 0,
    ]);

    $detector = new BankTransactionDuplicateDetector($this->organization);

    $transactions = [
        ['date' => $today, 'amount' => 5000, 'description' => 'Dup'], // Duplicate
        ['date' => $fiveDaysLater, 'amount' => 3000, 'description' => 'New'], // New
        ['date' => $today, 'amount' => 5000, 'description' => 'Dup2'], // Duplicate
    ];

    $duplicates = $detector->checkTransactions($transactions);

    expect($duplicates)->toHaveKey(0);
    expect($duplicates)->not->toHaveKey(1);
    expect($duplicates)->toHaveKey(2);
});

it('does not check vouchers from other organizations', function () {
    $today = now()->format('Y-m-d');

    $otherOrg = Organization::create([
        'name' => 'Other AB',
        'org_number' => '556999-9999',
    ]);

    $otherFiscalYear = FiscalYear::create([
        'organization_id' => $otherOrg->id,
        'name' => 'Räkenskapsår 2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    $otherBankAccount = Account::create([
        'organization_id' => $otherOrg->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $voucher = Voucher::create([
        'organization_id' => $otherOrg->id,
        'fiscal_year_id' => $otherFiscalYear->id,
        'voucher_number' => 1,
        'date' => $today,
        'description' => 'Inbetalning',
    ]);

    $voucher->transactions()->create([
        'account_id' => $otherBankAccount->id,
        'debit' => 5000,
        'credit' => 0,
    ]);

    // Check with original organization
    $detector = new BankTransactionDuplicateDetector($this->organization);

    $transaction = [
        'date' => $today,
        'amount' => 5000,
        'description' => 'Inbetalning',
    ];

    $duplicate = $detector->checkForDuplicate($transaction);

    expect($duplicate)->toBeNull();
});

it('returns higher confidence for similar descriptions', function () {
    $today = now()->format('Y-m-d');

    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => $today,
        'description' => 'BG inbetalning från Acme AB',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->bankAccount->id,
        'debit' => 5000,
        'credit' => 0,
    ]);

    $detector = new BankTransactionDuplicateDetector($this->organization);

    // Similar description
    $transaction1 = [
        'date' => $today,
        'amount' => 5000,
        'description' => 'BG inbetalning från Acme AB',
    ];

    // Different description
    $transaction2 = [
        'date' => $today,
        'amount' => 5000,
        'description' => 'Något helt annat',
    ];

    $duplicate1 = $detector->checkForDuplicate($transaction1);
    $duplicate2 = $detector->checkForDuplicate($transaction2);

    expect($duplicate1['confidence'])->toBeGreaterThan($duplicate2['confidence']);
});
