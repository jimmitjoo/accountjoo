<?php

use App\Models\Account;
use App\Models\Customer;
use App\Models\FiscalYear;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Organization;
use App\Services\InvoiceVoucherService;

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

    $this->customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Acme AB',
    ]);

    // Create required accounts
    $this->accountReceivable = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Kundfordringar',
        'type' => 'asset',
    ]);

    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning tjänster',
        'type' => 'revenue',
    ]);

    $this->vatAccount25 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2610',
        'name' => 'Utgående moms 25%',
        'type' => 'liability',
        'vat_code' => '25',
    ]);

    $this->invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
        'status' => 'draft',
    ]);

    InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'account_id' => $this->revenueAccount->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000,
        'vat_rate' => 25,
    ]);

    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);

    $this->service = new InvoiceVoucherService();
});

it('creates a voucher for an invoice', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    expect($voucher)->not->toBeNull();
    expect($voucher->organization_id)->toBe($this->organization->id);
    expect($voucher->fiscal_year_id)->toBe($this->fiscalYear->id);
});

it('sets voucher date to invoice date', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    expect($voucher->date->format('Y-m-d'))->toBe('2024-01-15');
});

it('creates voucher description with invoice number', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    expect($voucher->description)->toContain('Faktura #0001');
});

it('debits accounts receivable with total including VAT', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    $debitTransaction = $voucher->transactions
        ->where('account_id', $this->accountReceivable->id)
        ->first();

    expect((float) $debitTransaction->debit)->toBe(12500.0); // 10000 + 2500 VAT
});

it('credits revenue account with amount excluding VAT', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    $revenueTransaction = $voucher->transactions
        ->where('account_id', $this->revenueAccount->id)
        ->first();

    expect((float) $revenueTransaction->credit)->toBe(10000.0);
});

it('credits VAT account with VAT amount', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    $vatTransaction = $voucher->transactions
        ->where('account_id', $this->vatAccount25->id)
        ->first();

    expect((float) $vatTransaction->credit)->toBe(2500.0);
});

it('creates balanced voucher', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    $totalDebit = $voucher->transactions->sum('debit');
    $totalCredit = $voucher->transactions->sum('credit');

    expect(abs($totalDebit - $totalCredit))->toBeLessThan(0.01);
});

it('links voucher to invoice', function () {
    $voucher = $this->service->createVoucher($this->invoice);

    $this->invoice->refresh();
    expect($this->invoice->voucher_id)->toBe($voucher->id);
});

it('handles multiple invoice lines', function () {
    $revenueAccount2 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3012',
        'name' => 'Försäljning varor',
        'type' => 'revenue',
    ]);

    InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'account_id' => $revenueAccount2->id,
        'description' => 'Produkter',
        'quantity' => 5,
        'unit_price' => 500,
        'vat_rate' => 25,
    ]);

    $this->invoice->refresh();
    $voucher = $this->service->createVoucher($this->invoice);

    // Total: 10000 + 2500 + 2500 + 625 = 15625
    $debitTransaction = $voucher->transactions
        ->where('account_id', $this->accountReceivable->id)
        ->first();

    expect((float) $debitTransaction->debit)->toBe(15625.0);
});

it('uses default revenue account when line has no account', function () {
    // Create line without account
    $this->invoice->lines()->delete();
    InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'account_id' => null, // No account specified
        'description' => 'Service',
        'quantity' => 1,
        'unit_price' => 1000,
        'vat_rate' => 25,
    ]);

    // Create default revenue account (3000)
    $defaultRevenue = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3000',
        'name' => 'Försäljning',
        'type' => 'revenue',
    ]);

    $this->invoice->refresh();
    $voucher = $this->service->createVoucher($this->invoice);

    $revenueTransaction = $voucher->transactions
        ->where('account_id', $defaultRevenue->id)
        ->first();

    expect($revenueTransaction)->not->toBeNull();
    expect((float) $revenueTransaction->credit)->toBe(1000.0);
});
