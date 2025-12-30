<?php

use App\Livewire\Vouchers\VoucherIndex;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
    $this->user->organizations()->attach($this->organization);

    $this->fiscalYear = FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
});

it('renders the voucher index component', function () {
    Livewire::test(VoucherIndex::class)
        ->assertStatus(200)
        ->assertSee('Verifikat');
});

it('displays vouchers for the current organization', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test verifikat',
    ]);

    Livewire::test(VoucherIndex::class)
        ->assertSee('Test verifikat')
        ->assertSee('2024-01-15');
});

it('does not display vouchers from other organizations', function () {
    $otherOrg = Organization::create(['name' => 'Other AB', 'org_number' => '556999-8888']);
    $otherFiscalYear = FiscalYear::create([
        'organization_id' => $otherOrg->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    Voucher::create([
        'organization_id' => $otherOrg->id,
        'fiscal_year_id' => $otherFiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Secret voucher',
    ]);

    Livewire::test(VoucherIndex::class)
        ->assertDontSee('Secret voucher');
});

it('can filter vouchers by date range', function () {
    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Januari verifikat',
    ]);

    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
        'description' => 'Juni verifikat',
    ]);

    Livewire::test(VoucherIndex::class)
        ->set('dateFrom', '2024-06-01')
        ->set('dateTo', '2024-06-30')
        ->assertSee('Juni verifikat')
        ->assertDontSee('Januari verifikat');
});

it('can search vouchers by description', function () {
    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Kontorsmaterial',
    ]);

    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-16',
        'description' => 'Hyra lokal',
    ]);

    Livewire::test(VoucherIndex::class)
        ->set('search', 'kontors')
        ->assertSee('Kontorsmaterial')
        ->assertDontSee('Hyra lokal');
});

it('can filter vouchers by account', function () {
    $account1 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $account2 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '5010',
        'name' => 'Lokalhyra',
        'type' => 'expense',
    ]);

    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Banktransaktion',
    ]);

    Transaction::create([
        'voucher_id' => $voucher1->id,
        'account_id' => $account1->id,
        'debit' => 1000,
        'credit' => 0,
    ]);

    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-16',
        'description' => 'Hyresbetalning',
    ]);

    Transaction::create([
        'voucher_id' => $voucher2->id,
        'account_id' => $account2->id,
        'debit' => 5000,
        'credit' => 0,
    ]);

    Livewire::test(VoucherIndex::class)
        ->set('accountId', $account1->id)
        ->assertSee('Banktransaktion')
        ->assertDontSee('Hyresbetalning');
});

it('shows voucher totals', function () {
    $account1 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $account2 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning',
        'type' => 'revenue',
    ]);

    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning',
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $account1->id,
        'debit' => 12500,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $voucher->id,
        'account_id' => $account2->id,
        'debit' => 0,
        'credit' => 12500,
    ]);

    Livewire::test(VoucherIndex::class)
        ->assertSee('12 500,00');
});

it('paginates vouchers', function () {
    for ($i = 1; $i <= 30; $i++) {
        Voucher::create([
            'organization_id' => $this->organization->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'voucher_number' => $i,
            'date' => '2024-01-15',
            'description' => "Verifikat-$i-test",
        ]);
    }

    // Sorteras desc, så senaste (30) visas först, äldsta (1-5) på sida 2
    Livewire::test(VoucherIndex::class)
        ->assertSee('Verifikat-30-test')
        ->assertDontSee('Verifikat-5-test');
});

it('shows empty state when no vouchers', function () {
    Livewire::test(VoucherIndex::class)
        ->assertSee('Inga verifikat');
});
