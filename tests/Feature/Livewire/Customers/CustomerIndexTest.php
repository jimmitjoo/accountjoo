<?php

use App\Livewire\Customers\CustomerIndex;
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

it('renders the customer index component', function () {
    Livewire::test(CustomerIndex::class)
        ->assertStatus(200)
        ->assertSee('Kunder');
});

it('displays customers for the current organization', function () {
    Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Acme AB',
        'org_number' => '556111-2222',
    ]);

    Livewire::test(CustomerIndex::class)
        ->assertSee('Acme AB')
        ->assertSee('556111-2222');
});

it('does not display customers from other organizations', function () {
    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);

    Customer::create([
        'organization_id' => $otherOrg->id,
        'name' => 'Secret Customer',
    ]);

    Livewire::test(CustomerIndex::class)
        ->assertDontSee('Secret Customer');
});

it('can search customers by name', function () {
    Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Alpha Company',
    ]);

    Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Beta Corporation',
    ]);

    Livewire::test(CustomerIndex::class)
        ->set('search', 'alpha')
        ->assertSee('Alpha Company')
        ->assertDontSee('Beta Corporation');
});

it('can filter active customers', function () {
    Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Active Customer',
        'is_active' => true,
    ]);

    Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Inactive Customer',
        'is_active' => false,
    ]);

    Livewire::test(CustomerIndex::class)
        ->set('showInactive', false)
        ->assertSee('Active Customer')
        ->assertDontSee('Inactive Customer');
});

it('paginates customers', function () {
    for ($i = 1; $i <= 30; $i++) {
        Customer::create([
            'organization_id' => $this->organization->id,
            'name' => sprintf("Kund %02d Test", $i),
        ]);
    }

    // Sorteras på namn, så Kund 01-25 visas först, Kund 26-30 på sida 2
    Livewire::test(CustomerIndex::class)
        ->assertSee('Kund 01 Test')
        ->assertDontSee('Kund 26 Test');
});

it('shows empty state when no customers', function () {
    Livewire::test(CustomerIndex::class)
        ->assertSee('Inga kunder');
});
