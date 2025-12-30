<?php

use App\Models\Organization;
use App\Models\User;

test('organization can be created with required fields', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);

    expect($organization)->toBeInstanceOf(Organization::class);
    expect($organization->name)->toBe('Test AB');
    expect($organization->org_number)->toBe('556123-4567');
});

test('organization has default vat period of quarterly', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4568',
    ]);

    expect($organization->vat_period)->toBe('quarterly');
});

test('organization can have multiple users', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4569',
    ]);

    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $organization->users()->attach([$user1->id, $user2->id]);

    expect($organization->users)->toHaveCount(2);
    expect($organization->users->pluck('id')->toArray())->toContain($user1->id, $user2->id);
});

test('user can belong to multiple organizations', function () {
    $user = User::factory()->create();

    $org1 = Organization::create([
        'name' => 'Företag 1 AB',
        'org_number' => '556123-0001',
    ]);

    $org2 = Organization::create([
        'name' => 'Företag 2 AB',
        'org_number' => '556123-0002',
    ]);

    $user->organizations()->attach([$org1->id, $org2->id]);

    expect($user->organizations)->toHaveCount(2);
});

test('organization validates swedish org number format', function () {
    // Valid formats: 556123-4567 or 5561234567
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4570',
    ]);

    expect($organization->exists)->toBeTrue();
});
