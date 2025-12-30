<?php

use App\Models\Account;
use App\Models\Organization;
use Database\Seeders\BasAccountSeeder;

beforeEach(function () {
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
});

it('seeds bas accounts for an organization', function () {
    $seeder = new BasAccountSeeder();
    $seeder->seedAccountsForOrganization($this->organization);

    // Should have created many accounts
    expect($this->organization->accounts()->count())->toBeGreaterThan(100);
});

it('includes all account types', function () {
    $seeder = new BasAccountSeeder();
    $seeder->seedAccountsForOrganization($this->organization);

    $types = $this->organization->accounts()->pluck('type')->unique()->toArray();

    expect($types)->toContain('asset');
    expect($types)->toContain('liability');
    expect($types)->toContain('equity');
    expect($types)->toContain('revenue');
    expect($types)->toContain('expense');
});

it('includes vat codes on appropriate accounts', function () {
    $seeder = new BasAccountSeeder();
    $seeder->seedAccountsForOrganization($this->organization);

    $accountsWithVat = $this->organization->accounts()->whereNotNull('vat_code')->count();

    expect($accountsWithVat)->toBeGreaterThan(10);
});

it('includes common accounts', function () {
    $seeder = new BasAccountSeeder();
    $seeder->seedAccountsForOrganization($this->organization);

    // Check for some essential accounts
    expect($this->organization->accounts()->where('number', '1510')->exists())->toBeTrue(); // Kundfordringar
    expect($this->organization->accounts()->where('number', '1930')->exists())->toBeTrue(); // Företagskonto
    expect($this->organization->accounts()->where('number', '2081')->exists())->toBeTrue(); // Aktiekapital
    expect($this->organization->accounts()->where('number', '2440')->exists())->toBeTrue(); // Leverantörsskulder
    expect($this->organization->accounts()->where('number', '2610')->exists())->toBeTrue(); // Utgående moms 25%
    expect($this->organization->accounts()->where('number', '3011')->exists())->toBeTrue(); // Försäljning tjänster 25%
    expect($this->organization->accounts()->where('number', '7210')->exists())->toBeTrue(); // Löner till tjänstemän
});

it('does not duplicate accounts when run twice', function () {
    $seeder = new BasAccountSeeder();
    $seeder->seedAccountsForOrganization($this->organization);

    $countAfterFirst = $this->organization->accounts()->count();

    $seeder->seedAccountsForOrganization($this->organization);

    $countAfterSecond = $this->organization->accounts()->count();

    expect($countAfterSecond)->toBe($countAfterFirst);
});

it('seeds accounts for multiple organizations independently', function () {
    $org2 = Organization::create([
        'name' => 'Another AB',
        'org_number' => '556987-6543',
    ]);

    $seeder = new BasAccountSeeder();
    $seeder->seedAccountsForOrganization($this->organization);
    $seeder->seedAccountsForOrganization($org2);

    $count1 = $this->organization->accounts()->count();
    $count2 = $org2->accounts()->count();

    expect($count1)->toBe($count2);
    expect(Account::count())->toBe($count1 + $count2);
});

it('sets all accounts as active by default', function () {
    $seeder = new BasAccountSeeder();
    $seeder->seedAccountsForOrganization($this->organization);

    $inactiveCount = $this->organization->accounts()->where('is_active', false)->count();

    expect($inactiveCount)->toBe(0);
});
