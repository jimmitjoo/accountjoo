<?php

use App\Models\Account;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Organization;
use App\Models\User;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
    $this->user->organizations()->attach($this->organization);

    $this->customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Acme AB',
        'org_number' => '556999-8888',
        'address' => 'Storgatan 1',
        'postal_code' => '111 22',
        'city' => 'Stockholm',
    ]);

    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning tjänster',
        'type' => 'revenue',
    ]);

    $this->invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
        'status' => 'sent',
    ]);

    InvoiceLine::create([
        'invoice_id' => $this->invoice->id,
        'account_id' => $this->revenueAccount->id,
        'description' => 'Konsulttjänster',
        'quantity' => 10,
        'unit_price' => 1000,
        'vat_rate' => 25,
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
});

it('generates PDF for invoice', function () {
    $response = $this->get(route('invoices.pdf', $this->invoice));

    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
});

it('includes invoice number in PDF filename', function () {
    $response = $this->get(route('invoices.pdf', $this->invoice));

    $contentDisposition = $response->headers->get('content-disposition');
    expect($contentDisposition)->toContain('faktura-1.pdf');
});
