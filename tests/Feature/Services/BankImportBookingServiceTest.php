<?php

use App\Models\Account;
use App\Models\Customer;
use App\Models\FiscalYear;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use App\Services\BankImportBookingService;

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

    // Create necessary accounts
    Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Kundfordringar',
        'type' => 'asset',
    ]);

    Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2440',
        'name' => 'Leverantörsskulder',
        'type' => 'liability',
    ]);

    Account::create([
        'organization_id' => $this->organization->id,
        'number' => '6200',
        'name' => 'Övriga externa tjänster',
        'type' => 'expense',
    ]);

    $this->service = new BankImportBookingService($this->organization);
});

it('creates voucher for incoming payment with matched invoice', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
        'email' => 'kund@example.com',
    ]);

    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $customer->id,
        'invoice_number' => 1001,
        'ocr_number' => '10012',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'BG inbetalning',
        'amount' => 12500.00,
        'reference' => '10012',
    ];

    $voucher = $this->service->bookTransaction($transaction, $invoice->id);

    expect($voucher)->toBeInstanceOf(Voucher::class);
    expect($voucher->transactions)->toHaveCount(2);

    // Bank account (1930) should be debited
    $bankTransaction = $voucher->transactions->firstWhere('account.number', '1930');
    expect((float) $bankTransaction->debit)->toBe(12500.0);
    expect((float) $bankTransaction->credit)->toBe(0.0);

    // Customer receivables (1510) should be credited
    $receivableTransaction = $voucher->transactions->firstWhere('account.number', '1510');
    expect((float) $receivableTransaction->credit)->toBe(12500.0);
    expect((float) $receivableTransaction->debit)->toBe(0.0);
});

it('marks invoice as paid when booking with matched invoice', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
        'email' => 'kund@example.com',
    ]);

    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $customer->id,
        'invoice_number' => 1002,
        'ocr_number' => '10029',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'BG inbetalning',
        'amount' => 12500.00,
        'reference' => '10029',
    ];

    $this->service->bookTransaction($transaction, $invoice->id);

    $invoice->refresh();
    expect($invoice->status)->toBe('paid');
    expect($invoice->payment_date->format('Y-m-d'))->toBe('2024-01-30');
});

it('creates voucher for outgoing payment', function () {
    $transaction = [
        'date' => '2024-01-30',
        'description' => 'LEVERANTÖR AB',
        'amount' => -5000.00,
        'reference' => null,
    ];

    $voucher = $this->service->bookTransaction($transaction);

    expect($voucher)->toBeInstanceOf(Voucher::class);
    expect($voucher->transactions)->toHaveCount(2);

    // Bank account (1930) should be credited (money going out)
    $bankTransaction = $voucher->transactions->firstWhere('account.number', '1930');
    expect((float) $bankTransaction->credit)->toBe(5000.0);
    expect((float) $bankTransaction->debit)->toBe(0.0);

    // Supplier debt (2440) should be debited
    $supplierTransaction = $voucher->transactions->firstWhere('account.number', '2440');
    expect((float) $supplierTransaction->debit)->toBe(5000.0);
    expect((float) $supplierTransaction->credit)->toBe(0.0);
});

it('creates voucher for incoming payment without matched invoice', function () {
    $transaction = [
        'date' => '2024-01-30',
        'description' => 'Okänd inbetalning',
        'amount' => 5000.00,
        'reference' => null,
    ];

    $voucher = $this->service->bookTransaction($transaction);

    expect($voucher)->toBeInstanceOf(Voucher::class);
    expect($voucher->transactions)->toHaveCount(2);

    // Bank account (1930) should be debited (money coming in)
    $bankTransaction = $voucher->transactions->firstWhere('account.number', '1930');
    expect((float) $bankTransaction->debit)->toBe(5000.0);

    // Customer receivables (1510) should be credited
    $receivableTransaction = $voucher->transactions->firstWhere('account.number', '1510');
    expect((float) $receivableTransaction->credit)->toBe(5000.0);
});

it('uses transaction date as voucher date', function () {
    $transaction = [
        'date' => '2024-02-15',
        'description' => 'Test',
        'amount' => 1000.00,
        'reference' => null,
    ];

    $voucher = $this->service->bookTransaction($transaction);

    expect($voucher->date->format('Y-m-d'))->toBe('2024-02-15');
});

it('uses transaction description as voucher description', function () {
    $transaction = [
        'date' => '2024-01-30',
        'description' => 'ACME COMPANY AB Faktura',
        'amount' => 1000.00,
        'reference' => null,
    ];

    $voucher = $this->service->bookTransaction($transaction);

    expect($voucher->description)->toBe('ACME COMPANY AB Faktura');
});

it('books multiple transactions at once', function () {
    $transactions = [
        [
            'date' => '2024-01-30',
            'description' => 'Inbetalning 1',
            'amount' => 5000.00,
            'reference' => null,
        ],
        [
            'date' => '2024-01-29',
            'description' => 'Utbetalning 1',
            'amount' => -3000.00,
            'reference' => null,
        ],
    ];

    $vouchers = $this->service->bookMultipleTransactions($transactions);

    expect($vouchers)->toHaveCount(2);
});

it('assigns correct fiscal year to voucher', function () {
    $transaction = [
        'date' => '2024-06-15',
        'description' => 'Test',
        'amount' => 1000.00,
        'reference' => null,
    ];

    $voucher = $this->service->bookTransaction($transaction);

    expect($voucher->fiscal_year_id)->toBe($this->fiscalYear->id);
});
