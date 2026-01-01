<?php

use App\Livewire\Vouchers\VoucherWizardModal;
use App\Models\Account;
use App\Models\FiscalYear;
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

    $this->fiscalYear = FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => 'Räkenskapsår 2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    // Create required accounts
    $accounts = [
        ['number' => '1930', 'name' => 'Företagskonto', 'type' => 'asset'],
        ['number' => '2611', 'name' => 'Utg moms 25%', 'type' => 'liability'],
        ['number' => '2650', 'name' => 'Momsredovisning', 'type' => 'liability'],
        ['number' => '2710', 'name' => 'Personalskatt', 'type' => 'liability'],
        ['number' => '2731', 'name' => 'Arbetsgivaravgifter', 'type' => 'liability'],
        ['number' => '3001', 'name' => 'Försäljning 25%', 'type' => 'revenue'],
        ['number' => '4010', 'name' => 'Inköp varor', 'type' => 'expense'],
        ['number' => '6992', 'name' => 'Övriga kostnader', 'type' => 'expense'],
        ['number' => '8423', 'name' => 'Räntekostnader', 'type' => 'expense'],
    ];

    foreach ($accounts as $account) {
        Account::create([
            'organization_id' => $this->organization->id,
            'number' => $account['number'],
            'name' => $account['name'],
            'type' => $account['type'],
        ]);
    }

    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
});

it('can be rendered', function () {
    Livewire::test(VoucherWizardModal::class)
        ->assertStatus(200);
});

it('opens modal with transaction data', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning från kund',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->assertSet('isOpen', true)
        ->assertSet('transaction', $transaction)
        ->assertSet('step', 1);
});

it('shows categories with sales recommended for positive amount', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->assertSet('recommendedCategory', 'sales');
});

it('shows categories with taxes recommended for skatteverket payment', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => -45000,
        'description' => 'SKATTEVERKET',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->assertSet('recommendedCategory', 'taxes');
});

it('selects template and moves to step 2', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'sales_invoice_25')
        ->assertSet('selectedTemplateId', 'sales_invoice_25')
        ->assertSet('step', 2);
});

it('shows input fields for template with questions', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => -45000,
        'description' => 'SKATTEVERKET',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'tax_payment')
        ->assertSee('Arbetsgivaravgifter')
        ->assertSee('Moms att betala');
});

it('generates voucher preview for simple template', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning',
    ];

    $component = Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'sales_invoice_25')
        ->call('generatePreview')
        ->assertSet('step', 3);

    expect($component->get('previewRows'))->not->toBeEmpty();
});

it('generates voucher preview for tax payment with components', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => -45000,
        'description' => 'SKATTEVERKET',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'tax_payment')
        ->set('templateData.employer_contributions', 18500)
        ->set('templateData.withheld_tax', 14000)
        ->set('templateData.vat_payment', 12500)
        ->call('generatePreview')
        ->assertSet('step', 3);
});

it('validates that components sum matches total for tax payment', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => -45000,
        'description' => 'SKATTEVERKET',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'tax_payment')
        ->set('templateData.employer_contributions', 10000)  // Wrong sum
        ->call('generatePreview')
        ->assertHasErrors(['sum']);
});

it('can go back from step 2 to step 1', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'sales_invoice_25')
        ->assertSet('step', 2)
        ->call('goBack')
        ->assertSet('step', 1);
});

it('can go back from step 3 to step 2', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'sales_invoice_25')
        ->call('generatePreview')
        ->assertSet('step', 3)
        ->call('goBack')
        ->assertSet('step', 2);
});

it('closes modal', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('close')
        ->assertSet('isOpen', false);
});

it('saves voucher and dispatches event', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning från kund',
    ];

    Livewire::actingAs($this->user)
        ->test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'sales_invoice_25')
        ->call('generatePreview')
        ->call('save')
        ->assertDispatched('voucher-created');
});

it('resets state when modal is closed', function () {
    $transaction = [
        'date' => '2024-06-15',
        'amount' => 12500,
        'description' => 'Inbetalning',
    ];

    Livewire::test(VoucherWizardModal::class)
        ->call('open', $transaction)
        ->call('selectTemplate', 'sales_invoice_25')
        ->call('close')
        ->assertSet('step', 1)
        ->assertSet('selectedTemplateId', null)
        ->assertSet('previewRows', []);
});
