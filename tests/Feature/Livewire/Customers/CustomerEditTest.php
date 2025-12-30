<?php

use App\Livewire\Customers\CustomerEdit;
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

    $this->customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Original Name',
        'org_number' => '556111-2222',
        'address' => 'Storgatan 1',
        'postal_code' => '111 22',
        'city' => 'Stockholm',
        'email' => 'info@original.se',
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
});

it('renders the customer edit form', function () {
    Livewire::test(CustomerEdit::class, ['customer' => $this->customer])
        ->assertStatus(200)
        ->assertSee('Redigera kund');
});

it('loads existing customer data', function () {
    Livewire::test(CustomerEdit::class, ['customer' => $this->customer])
        ->assertSet('name', 'Original Name')
        ->assertSet('orgNumber', '556111-2222')
        ->assertSet('address', 'Storgatan 1')
        ->assertSet('postalCode', '111 22')
        ->assertSet('city', 'Stockholm')
        ->assertSet('email', 'info@original.se');
});

it('updates customer data', function () {
    Livewire::test(CustomerEdit::class, ['customer' => $this->customer])
        ->set('name', 'Updated Name')
        ->set('email', 'new@email.se')
        ->call('save')
        ->assertRedirect(route('customers.index'));

    $this->customer->refresh();
    expect($this->customer->name)->toBe('Updated Name');
    expect($this->customer->email)->toBe('new@email.se');
});

it('validates required name field', function () {
    Livewire::test(CustomerEdit::class, ['customer' => $this->customer])
        ->set('name', '')
        ->call('save')
        ->assertHasErrors(['name']);
});

it('validates email format', function () {
    Livewire::test(CustomerEdit::class, ['customer' => $this->customer])
        ->set('email', 'invalid-email')
        ->call('save')
        ->assertHasErrors(['email']);
});

it('can deactivate a customer', function () {
    Livewire::test(CustomerEdit::class, ['customer' => $this->customer])
        ->set('isActive', false)
        ->call('save');

    $this->customer->refresh();
    expect($this->customer->is_active)->toBeFalse();
});

it('can delete a customer without invoices', function () {
    Livewire::test(CustomerEdit::class, ['customer' => $this->customer])
        ->call('delete')
        ->assertRedirect(route('customers.index'));

    expect(Customer::find($this->customer->id))->toBeNull();
});
