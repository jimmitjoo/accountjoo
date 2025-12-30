<?php

use App\Livewire\Invoices\InvoiceCreate;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Organization;
use App\Models\User;
use Livewire\Livewire;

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
        'payment_term' => 30,
    ]);

    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning tjänster',
        'type' => 'revenue',
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
});

it('renders the invoice create form', function () {
    Livewire::test(InvoiceCreate::class)
        ->assertStatus(200)
        ->assertSee('Ny faktura');
});

it('sets invoice date to today by default', function () {
    Livewire::test(InvoiceCreate::class)
        ->assertSet('invoiceDate', now()->format('Y-m-d'));
});

it('calculates due date based on customer payment term', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('customerId', $this->customer->id)
        ->assertSet('dueDate', now()->addDays(30)->format('Y-m-d'));
});

it('creates an invoice with one line', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('customerId', $this->customer->id)
        ->set('lines.0.description', 'Konsulttjänster')
        ->set('lines.0.quantity', 10)
        ->set('lines.0.unitPrice', 1000)
        ->set('lines.0.vatRate', 25)
        ->set('lines.0.accountId', $this->revenueAccount->id)
        ->call('save')
        ->assertRedirect(route('invoices.index'));

    expect(Invoice::where('customer_id', $this->customer->id)->exists())->toBeTrue();
    expect(InvoiceLine::where('description', 'Konsulttjänster')->exists())->toBeTrue();
});

it('validates required customer', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('customerId', null)
        ->call('save')
        ->assertHasErrors(['customerId']);
});

it('validates at least one invoice line is required', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('customerId', $this->customer->id)
        ->set('lines', [])
        ->call('save')
        ->assertHasErrors(['lines']);
});

it('can add additional invoice lines', function () {
    Livewire::test(InvoiceCreate::class)
        ->assertCount('lines', 1)
        ->call('addLine')
        ->assertCount('lines', 2);
});

it('can remove invoice lines', function () {
    Livewire::test(InvoiceCreate::class)
        ->call('addLine')
        ->assertCount('lines', 2)
        ->call('removeLine', 0)
        ->assertCount('lines', 1);
});

it('calculates line totals correctly', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('lines.0.quantity', 5)
        ->set('lines.0.unitPrice', 200)
        ->set('lines.0.vatRate', 25)
        ->assertSet('lines.0.lineTotal', 1000)
        ->assertSet('lines.0.vatAmount', 250);
});

it('calculates invoice totals correctly', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('lines.0.quantity', 10)
        ->set('lines.0.unitPrice', 1000)
        ->set('lines.0.vatRate', 25)
        ->assertSet('totalExcludingVat', 10000)
        ->assertSet('totalVat', 2500)
        ->assertSet('totalIncludingVat', 12500);
});

it('auto-generates next invoice number', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 5,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    Livewire::test(InvoiceCreate::class)
        ->assertSet('invoiceNumber', 6);
});

it('starts invoice numbers at 1 for new organization', function () {
    Livewire::test(InvoiceCreate::class)
        ->assertSet('invoiceNumber', 1);
});

it('automatically generates OCR number when creating invoice', function () {
    Livewire::test(InvoiceCreate::class)
        ->set('customerId', $this->customer->id)
        ->set('lines.0.description', 'Test')
        ->set('lines.0.quantity', 1)
        ->set('lines.0.unitPrice', 100)
        ->set('lines.0.vatRate', 25)
        ->set('lines.0.accountId', $this->revenueAccount->id)
        ->call('save');

    $invoice = Invoice::where('customer_id', $this->customer->id)->first();
    expect($invoice->ocr_number)->not->toBeNull();
    expect(strlen($invoice->ocr_number))->toBeGreaterThanOrEqual(2);
});
