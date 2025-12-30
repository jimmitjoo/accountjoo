<?php

use App\Livewire\Invoices\InvoiceEdit;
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

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
});

it('renders the invoice edit form', function () {
    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->assertStatus(200)
        ->assertSee('Redigera faktura');
});

it('loads existing invoice data', function () {
    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->assertSet('customerId', $this->customer->id)
        ->assertSet('invoiceDate', '2024-01-15')
        ->assertSet('dueDate', '2024-02-14');
});

it('loads existing invoice lines', function () {
    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->assertSet('lines.0.description', 'Konsulttjänster')
        ->assertSet('lines.0.quantity', 10.0)
        ->assertSet('lines.0.unitPrice', '1000.00');
});

it('updates invoice data', function () {
    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->set('reference', 'Projekt X')
        ->call('save')
        ->assertRedirect(route('invoices.index'));

    $this->invoice->refresh();
    expect($this->invoice->reference)->toBe('Projekt X');
});

it('cannot edit sent invoice', function () {
    $this->invoice->update(['status' => 'sent']);

    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->assertSet('isLocked', true);
});

it('can delete draft invoice', function () {
    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->call('delete')
        ->assertRedirect(route('invoices.index'));

    expect(Invoice::find($this->invoice->id))->toBeNull();
});

it('cannot delete sent invoice', function () {
    $this->invoice->update(['status' => 'sent']);

    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->call('delete')
        ->assertHasErrors(['delete']);

    expect(Invoice::find($this->invoice->id))->not->toBeNull();
});

it('can send draft invoice', function () {
    // Create fiscal year for voucher creation
    $fiscalYear = \App\Models\FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);
    session(['current_fiscal_year_id' => $fiscalYear->id]);

    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->call('send');

    $this->invoice->refresh();
    expect($this->invoice->status)->toBe('sent');
});

it('creates voucher when sending invoice', function () {
    $fiscalYear = \App\Models\FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);
    session(['current_fiscal_year_id' => $fiscalYear->id]);

    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->call('send');

    $this->invoice->refresh();
    expect($this->invoice->voucher_id)->not->toBeNull();
    expect($this->invoice->voucher)->not->toBeNull();
});

it('can mark invoice as paid', function () {
    $fiscalYear = \App\Models\FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);
    session(['current_fiscal_year_id' => $fiscalYear->id]);

    $this->invoice->update(['status' => 'sent']);

    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->call('markAsPaid');

    $this->invoice->refresh();
    expect($this->invoice->status)->toBe('paid');
});

it('creates payment voucher when marking as paid', function () {
    $fiscalYear = \App\Models\FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);
    session(['current_fiscal_year_id' => $fiscalYear->id]);

    $this->invoice->update(['status' => 'sent']);

    Livewire::test(InvoiceEdit::class, ['invoice' => $this->invoice])
        ->call('markAsPaid');

    $this->invoice->refresh();
    expect($this->invoice->payment_voucher_id)->not->toBeNull();
    expect($this->invoice->payment_date)->not->toBeNull();
});
