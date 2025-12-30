<?php

use App\Models\Account;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Organization;

beforeEach(function () {
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);

    $this->customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
    ]);

    $this->invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);
});

it('can create an invoice line', function () {
    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    expect($line)->toBeInstanceOf(InvoiceLine::class);
    expect($line->description)->toBe('Konsulttjänster');
    expect($line->quantity)->toBe(10.0);
    expect((float) $line->unit_price)->toBe(1000.00);
    expect($line->vat_rate)->toBe(25);
});

it('belongs to an invoice', function () {
    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    expect($line->invoice)->toBeInstanceOf(Invoice::class);
    expect($line->invoice->id)->toBe($this->invoice->id);
});

it('calculates line total excluding vat', function () {
    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    expect($line->totalExcludingVat())->toBe(10000.00);
});

it('calculates line vat amount', function () {
    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    expect($line->vatAmount())->toBe(2500.00);
});

it('calculates line total including vat', function () {
    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    expect($line->totalIncludingVat())->toBe(12500.00);
});

it('handles different vat rates', function () {
    $line25 = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Standard 25%',
        'quantity' => 1,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    $line12 = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Mat 12%',
        'quantity' => 1,
        'unit_price' => 1000.00,
        'vat_rate' => 12,
    ]);

    $line6 = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Böcker 6%',
        'quantity' => 1,
        'unit_price' => 1000.00,
        'vat_rate' => 6,
    ]);

    $line0 = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Momsfri',
        'quantity' => 1,
        'unit_price' => 1000.00,
        'vat_rate' => 0,
    ]);

    expect($line25->vatAmount())->toBe(250.00);
    expect($line12->vatAmount())->toBe(120.00);
    expect($line6->vatAmount())->toBe(60.00);
    expect($line0->vatAmount())->toBe(0.00);
});

it('handles decimal quantities', function () {
    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Timmar',
        'quantity' => 7.5,
        'unit_price' => 800.00,
        'vat_rate' => 25,
    ]);

    expect($line->totalExcludingVat())->toBe(6000.00);
});

it('can link to an account', function () {
    $account = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning tjänster 25%',
        'type' => 'revenue',
        'vat_code' => '25',
    ]);

    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'account_id' => $account->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    expect($line->account)->toBeInstanceOf(Account::class);
    expect($line->account->id)->toBe($account->id);
});

it('has default vat rate of 25', function () {
    $line = InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'description' => 'Tjänst',
        'quantity' => 1,
        'unit_price' => 1000.00,
    ]);

    expect($line->vat_rate)->toBe(25);
});
