<?php

use App\Models\FiscalYear;
use App\Models\Organization;

test('fiscal year can be created with required fields', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);

    $fiscalYear = FiscalYear::create([
        'organization_id' => $organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    expect($fiscalYear)->toBeInstanceOf(FiscalYear::class);
    expect($fiscalYear->name)->toBe('2024');
    expect($fiscalYear->start_date->format('Y-m-d'))->toBe('2024-01-01');
    expect($fiscalYear->end_date->format('Y-m-d'))->toBe('2024-12-31');
});

test('fiscal year belongs to organization', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4568',
    ]);

    $fiscalYear = FiscalYear::create([
        'organization_id' => $organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    expect($fiscalYear->organization)->toBeInstanceOf(Organization::class);
    expect($fiscalYear->organization->id)->toBe($organization->id);
});

test('organization has many fiscal years', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4569',
    ]);

    FiscalYear::create([
        'organization_id' => $organization->id,
        'name' => '2023',
        'start_date' => '2023-01-01',
        'end_date' => '2023-12-31',
    ]);

    FiscalYear::create([
        'organization_id' => $organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    expect($organization->fiscalYears)->toHaveCount(2);
});

test('fiscal year can be locked', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4570',
    ]);

    $fiscalYear = FiscalYear::create([
        'organization_id' => $organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
        'is_locked' => false,
    ]);

    expect($fiscalYear->is_locked)->toBeFalse();

    $fiscalYear->update(['is_locked' => true]);

    expect($fiscalYear->fresh()->is_locked)->toBeTrue();
});

test('fiscal year defaults to unlocked', function () {
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4571',
    ]);

    $fiscalYear = FiscalYear::create([
        'organization_id' => $organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    expect($fiscalYear->is_locked)->toBeFalse();
});

test('fiscal year supports broken fiscal year', function () {
    // Swedish companies can have "brutet räkenskapsår" (e.g., July-June)
    $organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4572',
    ]);

    $fiscalYear = FiscalYear::create([
        'organization_id' => $organization->id,
        'name' => '2024/2025',
        'start_date' => '2024-07-01',
        'end_date' => '2025-06-30',
    ]);

    expect($fiscalYear->start_date->format('Y-m-d'))->toBe('2024-07-01');
    expect($fiscalYear->end_date->format('Y-m-d'))->toBe('2025-06-30');
});
