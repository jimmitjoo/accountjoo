<?php

use App\Models\Customer;
use App\Models\Organization;

beforeEach(function () {
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
});

it('can create a customer', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
        'org_number' => '556789-0123',
        'address' => 'Storgatan 1',
        'postal_code' => '111 22',
        'city' => 'Stockholm',
        'country' => 'SE',
        'email' => 'faktura@kund.se',
        'phone' => '08-123456',
        'payment_term' => 30,
    ]);

    expect($customer)->toBeInstanceOf(Customer::class);
    expect($customer->name)->toBe('Kund AB');
    expect($customer->org_number)->toBe('556789-0123');
    expect($customer->payment_term)->toBe(30);
});

it('belongs to an organization', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
    ]);

    expect($customer->organization)->toBeInstanceOf(Organization::class);
    expect($customer->organization->id)->toBe($this->organization->id);
});

it('has default payment term of 30 days', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
    ]);

    expect($customer->payment_term)->toBe(30);
});

it('has default country of SE', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Kund AB',
    ]);

    expect($customer->country)->toBe('SE');
});

it('can have optional fields empty', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Minimal Kund',
    ]);

    expect($customer->org_number)->toBeNull();
    expect($customer->address)->toBeNull();
    expect($customer->email)->toBeNull();
    expect($customer->phone)->toBeNull();
});

it('can list customers for an organization', function () {
    Customer::create(['organization_id' => $this->organization->id, 'name' => 'Kund 1']);
    Customer::create(['organization_id' => $this->organization->id, 'name' => 'Kund 2']);
    Customer::create(['organization_id' => $this->organization->id, 'name' => 'Kund 3']);

    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    Customer::create(['organization_id' => $otherOrg->id, 'name' => 'Other Customer']);

    expect($this->organization->customers()->count())->toBe(3);
    expect($otherOrg->customers()->count())->toBe(1);
});

it('is scoped to organization', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Scoped Customer',
    ]);

    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);

    expect($this->organization->customers->pluck('name'))->toContain('Scoped Customer');
    expect($otherOrg->customers->pluck('name'))->not->toContain('Scoped Customer');
});

it('can be marked as active or inactive', function () {
    $activeCustomer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Active Customer',
        'is_active' => true,
    ]);

    $inactiveCustomer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Inactive Customer',
        'is_active' => false,
    ]);

    expect($activeCustomer->is_active)->toBeTrue();
    expect($inactiveCustomer->is_active)->toBeFalse();
});

it('is active by default', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Default Active',
    ]);

    expect($customer->is_active)->toBeTrue();
});
