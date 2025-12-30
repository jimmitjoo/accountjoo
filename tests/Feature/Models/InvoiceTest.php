<?php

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
});

it('can create an invoice', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
        'status' => 'draft',
        'reference' => 'Projekt X',
    ]);

    expect($invoice)->toBeInstanceOf(Invoice::class);
    expect($invoice->invoice_number)->toBe(1);
    expect($invoice->status)->toBe('draft');
});

it('belongs to an organization', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    expect($invoice->organization)->toBeInstanceOf(Organization::class);
    expect($invoice->organization->id)->toBe($this->organization->id);
});

it('belongs to a customer', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    expect($invoice->customer)->toBeInstanceOf(Customer::class);
    expect($invoice->customer->id)->toBe($this->customer->id);
});

it('has default status of draft', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    expect($invoice->status)->toBe('draft');
});

it('can have invoice lines', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    InvoiceLine::create([
        'invoice_id' => $invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    InvoiceLine::create([
        'invoice_id' => $invoice->id,
        'description' => 'Resekostnader',
        'quantity' => 1,
        'unit_price' => 500.00,
        'vat_rate' => 25,
    ]);

    expect($invoice->lines()->count())->toBe(2);
});

it('calculates total amount excluding vat', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    InvoiceLine::create([
        'invoice_id' => $invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    InvoiceLine::create([
        'invoice_id' => $invoice->id,
        'description' => 'Resekostnader',
        'quantity' => 1,
        'unit_price' => 500.00,
        'vat_rate' => 25,
    ]);

    expect($invoice->totalExcludingVat())->toBe(10500.00);
});

it('calculates total vat', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    InvoiceLine::create([
        'invoice_id' => $invoice->id,
        'description' => 'Konsulttjänster 25%',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    InvoiceLine::create([
        'invoice_id' => $invoice->id,
        'description' => 'Böcker 6%',
        'quantity' => 5,
        'unit_price' => 200.00,
        'vat_rate' => 6,
    ]);

    // 10000 * 0.25 = 2500
    // 1000 * 0.06 = 60
    // Total VAT = 2560
    expect($invoice->totalVat())->toBe(2560.00);
});

it('calculates total including vat', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    InvoiceLine::create([
        'invoice_id' => $invoice->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000.00,
        'vat_rate' => 25,
    ]);

    // 10000 + 2500 = 12500
    expect($invoice->totalIncludingVat())->toBe(12500.00);
});

it('has unique invoice number per organization', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    $this->expectException(\Illuminate\Database\QueryException::class);

    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-16',
        'due_date' => '2024-02-15',
    ]);
});

it('allows same invoice number for different organizations', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    $otherCustomer = Customer::create(['organization_id' => $otherOrg->id, 'name' => 'Other Customer']);

    $invoice2 = Invoice::create([
        'organization_id' => $otherOrg->id,
        'customer_id' => $otherCustomer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    expect($invoice2)->toBeInstanceOf(Invoice::class);
});

it('can be listed for a customer', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 2,
        'invoice_date' => '2024-02-15',
        'due_date' => '2024-03-14',
    ]);

    expect($this->customer->invoices()->count())->toBe(2);
});
