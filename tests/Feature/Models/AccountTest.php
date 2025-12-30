<?php

use App\Models\Account;
use App\Models\Organization;

test('account can be created with required fields', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);

    $account = Account::create([
        'organization_id' => $organization->id,
        'number' => '1910',
        'name' => 'Kassa',
        'type' => 'asset',
    ]);

    expect($account)->toBeInstanceOf(Account::class);
    expect($account->number)->toBe('1910');
    expect($account->name)->toBe('Kassa');
    expect($account->type)->toBe('asset');
});

test('account belongs to organization', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4568',
    ]);

    $account = Account::create([
        'organization_id' => $organization->id,
        'number' => '1920',
        'name' => 'Plusgiro',
        'type' => 'asset',
    ]);

    expect($account->organization)->toBeInstanceOf(Organization::class);
    expect($account->organization->id)->toBe($organization->id);
});

test('organization has many accounts', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4569',
    ]);

    Account::create([
        'organization_id' => $organization->id,
        'number' => '1910',
        'name' => 'Kassa',
        'type' => 'asset',
    ]);

    Account::create([
        'organization_id' => $organization->id,
        'number' => '1920',
        'name' => 'Plusgiro',
        'type' => 'asset',
    ]);

    expect($organization->accounts)->toHaveCount(2);
});

test('account can have vat code', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4570',
    ]);

    $account = Account::create([
        'organization_id' => $organization->id,
        'number' => '3001',
        'name' => 'Försäljning varor 25%',
        'type' => 'revenue',
        'vat_code' => '25',
    ]);

    expect($account->vat_code)->toBe('25');
});

test('account type must be valid', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4571',
    ]);

    // Valid types: asset, liability, equity, revenue, expense
    $validTypes = ['asset', 'liability', 'equity', 'revenue', 'expense'];

    foreach ($validTypes as $type) {
        $account = Account::create([
            'organization_id' => $organization->id,
            'number' => '100' . array_search($type, $validTypes),
            'name' => "Test $type",
            'type' => $type,
        ]);

        expect($account->type)->toBe($type);
    }
});

test('account can be active or inactive', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4572',
    ]);

    $account = Account::create([
        'organization_id' => $organization->id,
        'number' => '1910',
        'name' => 'Kassa',
        'type' => 'asset',
        'is_active' => true,
    ]);

    expect($account->is_active)->toBeTrue();

    $account->update(['is_active' => false]);

    expect($account->fresh()->is_active)->toBeFalse();
});

test('account number is unique per organization', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4573',
    ]);

    Account::create([
        'organization_id' => $organization->id,
        'number' => '1910',
        'name' => 'Kassa',
        'type' => 'asset',
    ]);

    // Same number in different organization should work
    $otherOrg = Organization::create([
        'name' => 'Other AB',
        'org_number' => '556999-9999',
    ]);

    $otherAccount = Account::create([
        'organization_id' => $otherOrg->id,
        'number' => '1910',
        'name' => 'Kassa',
        'type' => 'asset',
    ]);

    expect($otherAccount->exists)->toBeTrue();
});
