<?php

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use App\Services\InvoiceMatcherService;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
    $this->user->organizations()->attach($this->organization);

    $this->customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
        'email' => 'kund@example.com',
    ]);

    $this->matcher = new InvoiceMatcherService($this->organization);
});

it('matches by OCR number', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1001,
        'ocr_number' => '10012',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'BG 5888-9098',
        'amount' => 12500.00,
        'reference' => '10012',
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toHaveCount(1);
    expect($matches[0]['invoice']->id)->toBe($invoice->id);
    expect($matches[0]['match_type'])->toBe('ocr');
    expect($matches[0]['confidence'])->toBe(100);
});

it('matches by amount when OCR not found', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1002,
        'ocr_number' => '10029',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);
    $invoice->lines()->create([
        'description' => 'Konsulttjänster',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'Inbetalning',
        'amount' => 12500.00, // 10000 + 25% VAT
        'reference' => null,
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toHaveCount(1);
    expect($matches[0]['invoice']->id)->toBe($invoice->id);
    expect($matches[0]['match_type'])->toBe('amount');
    expect($matches[0]['confidence'])->toBeLessThan(100);
});

it('does not match paid invoices', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1003,
        'ocr_number' => '10033',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'paid',
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'BG inbetalning',
        'amount' => 12500.00,
        'reference' => '10033',
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toBeEmpty();
});

it('does not match draft invoices', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1004,
        'ocr_number' => '10040',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'draft',
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'Inbetalning',
        'amount' => 12500.00,
        'reference' => '10040',
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toBeEmpty();
});

it('extracts OCR from transaction description', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1005,
        'ocr_number' => '10057',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'BG 5888-9098 OCR 10057',
        'amount' => 12500.00,
        'reference' => null,
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toHaveCount(1);
    expect($matches[0]['match_type'])->toBe('ocr');
});

it('returns multiple matches when amount matches multiple invoices', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1006,
        'ocr_number' => '10064',
        'invoice_date' => '2024-01-10',
        'due_date' => '2024-02-10',
        'status' => 'sent',
    ])->lines()->create([
        'description' => 'Tjänst A',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1007,
        'ocr_number' => '10071',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ])->lines()->create([
        'description' => 'Tjänst B',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'Inbetalning',
        'amount' => 12500.00,
        'reference' => null,
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toHaveCount(2);
});

it('prioritizes OCR match over amount match', function () {
    $invoiceWithOcr = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1008,
        'ocr_number' => '10088',
        'invoice_date' => '2024-01-10',
        'due_date' => '2024-02-10',
        'status' => 'sent',
    ]);
    $invoiceWithOcr->lines()->create([
        'description' => 'Tjänst',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    $otherInvoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1009,
        'ocr_number' => '10095',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);
    $otherInvoice->lines()->create([
        'description' => 'Tjänst',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'Inbetalning',
        'amount' => 12500.00,
        'reference' => '10088',
    ];

    $matches = $this->matcher->findMatches($transaction);

    // Should return OCR match first with highest confidence
    expect($matches[0]['match_type'])->toBe('ocr');
    expect($matches[0]['invoice']->id)->toBe($invoiceWithOcr->id);
});

it('returns empty array for outgoing transactions', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1010,
        'ocr_number' => '10102',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'Utbetalning',
        'amount' => -12500.00,
        'reference' => '10102',
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toBeEmpty();
});

it('matches by customer name in description', function () {
    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1011,
        'ocr_number' => '10119',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);
    $invoice->lines()->create([
        'description' => 'Konsulttjänster',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    $transaction = [
        'date' => '2024-01-30',
        'description' => 'KUND AB Betalning',
        'amount' => 12500.00,
        'reference' => null,
    ];

    $matches = $this->matcher->findMatches($transaction);

    expect($matches)->toHaveCount(1);
    expect($matches[0]['match_type'])->toBe('customer_amount');
});
