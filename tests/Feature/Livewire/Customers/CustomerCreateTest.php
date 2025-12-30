<?php

use App\Livewire\Customers\CustomerCreate;
use App\Models\Customer;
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

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
});

it('renders the customer create form', function () {
    Livewire::test(CustomerCreate::class)
        ->assertStatus(200)
        ->assertSee('Ny kund');
});

it('creates a customer with required fields', function () {
    Livewire::test(CustomerCreate::class)
        ->set('name', 'Acme AB')
        ->call('save')
        ->assertRedirect(route('customers.index'));

    expect(Customer::where('name', 'Acme AB')->exists())->toBeTrue();
});

it('creates a customer with all fields', function () {
    Livewire::test(CustomerCreate::class)
        ->set('name', 'Acme AB')
        ->set('orgNumber', '556111-2222')
        ->set('address', 'Storgatan 1')
        ->set('postalCode', '111 22')
        ->set('city', 'Stockholm')
        ->set('country', 'SE')
        ->set('email', 'info@acme.se')
        ->set('phone', '08-123 456')
        ->set('paymentTerm', 30)
        ->call('save');

    $customer = Customer::where('name', 'Acme AB')->first();

    expect($customer)->not->toBeNull();
    expect($customer->org_number)->toBe('556111-2222');
    expect($customer->address)->toBe('Storgatan 1');
    expect($customer->postal_code)->toBe('111 22');
    expect($customer->city)->toBe('Stockholm');
    expect($customer->email)->toBe('info@acme.se');
    expect($customer->phone)->toBe('08-123 456');
    expect($customer->payment_term)->toBe(30);
});

it('validates required name field', function () {
    Livewire::test(CustomerCreate::class)
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name']);
});

it('validates email format', function () {
    Livewire::test(CustomerCreate::class)
        ->set('name', 'Acme AB')
        ->set('email', 'invalid-email')
        ->call('save')
        ->assertHasErrors(['email']);
});

it('sets default values for new customer', function () {
    Livewire::test(CustomerCreate::class)
        ->assertSet('country', 'SE')
        ->assertSet('paymentTerm', 30);
});

it('creates customer for current organization', function () {
    Livewire::test(CustomerCreate::class)
        ->set('name', 'Test Customer')
        ->call('save');

    $customer = Customer::where('name', 'Test Customer')->first();
    expect($customer->organization_id)->toBe($this->organization->id);
});
