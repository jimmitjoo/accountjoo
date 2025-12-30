<?php

use App\Livewire\Invoices\InvoiceIndex;
use App\Models\Customer;
use App\Models\Invoice;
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

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
});

it('renders the invoice index component', function () {
    Livewire::test(InvoiceIndex::class)
        ->assertStatus(200)
        ->assertSee('Fakturor');
});

it('displays invoices for the current organization', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
        'status' => 'sent',
    ]);

    Livewire::test(InvoiceIndex::class)
        ->assertSee('Acme AB')
        ->assertSee('2024-01-15');
});

it('does not display invoices from other organizations', function () {
    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    $otherCustomer = Customer::create([
        'organization_id' => $otherOrg->id,
        'name' => 'Secret Customer',
    ]);

    Invoice::create([
        'organization_id' => $otherOrg->id,
        'customer_id' => $otherCustomer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    Livewire::test(InvoiceIndex::class)
        ->assertDontSee('Secret Customer');
});

it('can filter invoices by status', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
        'status' => 'draft',
    ]);

    $customer2 = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Beta Corp',
    ]);

    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $customer2->id,
        'invoice_number' => 2,
        'invoice_date' => '2024-01-16',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);

    Livewire::test(InvoiceIndex::class)
        ->set('status', 'draft')
        ->assertSee('Acme AB')
        ->assertDontSee('Beta Corp');
});

it('can search invoices by customer name', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
    ]);

    $customer2 = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Beta Corp',
    ]);

    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $customer2->id,
        'invoice_number' => 2,
        'invoice_date' => '2024-01-16',
        'due_date' => '2024-02-15',
    ]);

    Livewire::test(InvoiceIndex::class)
        ->set('search', 'acme')
        ->assertSee('Acme AB')
        ->assertDontSee('Beta Corp');
});

it('shows empty state when no invoices', function () {
    Livewire::test(InvoiceIndex::class)
        ->assertSee('Inga fakturor');
});

it('displays invoice status badges', function () {
    Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'invoice_number' => 1,
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-14',
        'status' => 'sent',
    ]);

    Livewire::test(InvoiceIndex::class)
        ->assertSee('Skickad');
});
