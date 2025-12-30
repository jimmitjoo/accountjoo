<?php

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use App\Services\VatReportService;
use Carbon\Carbon;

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

    // Create VAT accounts
    $this->vatAccounts = [
        '2610' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2610',
            'name' => 'Utgående moms 25%',
            'type' => 'liability',
        ]),
        '2620' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2620',
            'name' => 'Utgående moms 12%',
            'type' => 'liability',
        ]),
        '2630' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2630',
            'name' => 'Utgående moms 6%',
            'type' => 'liability',
        ]),
        '2640' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2640',
            'name' => 'Ingående moms',
            'type' => 'asset',
        ]),
    ];

    // Create revenue/expense accounts
    $this->revenueAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3010',
        'name' => 'Försäljning',
        'type' => 'revenue',
    ]);

    $this->expenseAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '4010',
        'name' => 'Varuinköp',
        'type' => 'expense',
    ]);

    $this->bankAccount = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Bankkonto',
        'type' => 'asset',
    ]);
});

it('calculates output VAT 25% for a period', function () {
    // Create a sales voucher with 25% VAT
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning med 25% moms',
    ]);

    // Sales 10000 + VAT 2500 = 12500
    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-01-31');

    expect($report['output_vat_25'])->toBe(2500.0);
});

it('calculates output VAT 12% for a period', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-02-10',
        'description' => 'Försäljning med 12% moms',
    ]);

    // Sales 10000 + VAT 1200 = 11200
    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 11200, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2620']->id, 'debit' => 0, 'credit' => 1200],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-02-01', '2024-02-29');

    expect($report['output_vat_12'])->toBe(1200.0);
});

it('calculates output VAT 6% for a period', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-03-15',
        'description' => 'Försäljning med 6% moms',
    ]);

    // Sales 10000 + VAT 600 = 10600
    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 10600, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2630']->id, 'debit' => 0, 'credit' => 600],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-03-01', '2024-03-31');

    expect($report['output_vat_6'])->toBe(600.0);
});

it('calculates input VAT for a period', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-20',
        'description' => 'Inköp med moms',
    ]);

    // Purchase 8000 + VAT 2000 = 10000
    $voucher->transactions()->createMany([
        ['account_id' => $this->expenseAccount->id, 'debit' => 8000, 'credit' => 0],
        ['account_id' => $this->vatAccounts['2640']->id, 'debit' => 2000, 'credit' => 0],
        ['account_id' => $this->bankAccount->id, 'debit' => 0, 'credit' => 10000],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-01-31');

    expect($report['input_vat'])->toBe(2000.0);
});

it('calculates VAT to pay as output minus input', function () {
    // Sales with 25% VAT
    $salesVoucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-10',
        'description' => 'Försäljning',
    ]);

    $salesVoucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    // Purchase with VAT
    $purchaseVoucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-15',
        'description' => 'Inköp',
    ]);

    $purchaseVoucher->transactions()->createMany([
        ['account_id' => $this->expenseAccount->id, 'debit' => 4000, 'credit' => 0],
        ['account_id' => $this->vatAccounts['2640']->id, 'debit' => 1000, 'credit' => 0],
        ['account_id' => $this->bankAccount->id, 'debit' => 0, 'credit' => 5000],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-01-31');

    expect($report['output_vat_25'])->toBe(2500.0)
        ->and($report['input_vat'])->toBe(1000.0)
        ->and($report['vat_to_pay'])->toBe(1500.0); // 2500 - 1000
});

it('only includes transactions within the period', function () {
    // Transaction in January
    $janVoucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Januariförsäljning',
    ]);

    $janVoucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    // Transaction in February
    $febVoucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-02-15',
        'description' => 'Februariförsäljning',
    ]);

    $febVoucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 6250, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 5000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 1250],
    ]);

    $service = new VatReportService($this->organization);

    // January report should only include January transaction
    $janReport = $service->calculate('2024-01-01', '2024-01-31');
    expect($janReport['output_vat_25'])->toBe(2500.0);

    // February report should only include February transaction
    $febReport = $service->calculate('2024-02-01', '2024-02-29');
    expect($febReport['output_vat_25'])->toBe(1250.0);
});

it('calculates sales base amounts excluding VAT', function () {
    // Sales with 25% VAT - net amount 10000
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning med 25% moms',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-01-31');

    // Base amount is VAT amount / VAT rate * 100
    expect($report['sales_base_25'])->toBe(10000.0);
});

it('handles quarterly period', function () {
    // Create transactions across Q1
    foreach (['2024-01-15', '2024-02-15', '2024-03-15'] as $index => $date) {
        $voucher = Voucher::create([
            'organization_id' => $this->organization->id,
            'fiscal_year_id' => $this->fiscalYear->id,
            'voucher_number' => $index + 1,
            'date' => $date,
            'description' => 'Försäljning',
        ]);

        $voucher->transactions()->createMany([
            ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
            ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
            ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
        ]);
    }

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-03-31');

    expect($report['output_vat_25'])->toBe(7500.0); // 2500 * 3
});

it('generates SKV4700 data structure', function () {
    // Sales with 25% VAT
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    $service = new VatReportService($this->organization);
    $skv4700 = $service->generateSkv4700('2024-01-01', '2024-01-31');

    expect($skv4700)->toHaveKeys([
        'organization_name',
        'organization_number',
        'period_start',
        'period_end',
        'ruta_05', // Försäljning 25%
        'ruta_06', // Försäljning 12%
        'ruta_07', // Försäljning 6%
        'ruta_10', // Utgående moms 25%
        'ruta_11', // Utgående moms 12%
        'ruta_12', // Utgående moms 6%
        'ruta_48', // Ingående moms
        'ruta_49', // Moms att betala/få tillbaka
    ]);

    expect($skv4700['ruta_05'])->toBe(10000.0)
        ->and($skv4700['ruta_10'])->toBe(2500.0)
        ->and($skv4700['ruta_49'])->toBe(2500.0);
});

it('returns negative VAT to pay when input exceeds output', function () {
    // Only purchase with VAT - no sales
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-20',
        'description' => 'Inköp',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->expenseAccount->id, 'debit' => 8000, 'credit' => 0],
        ['account_id' => $this->vatAccounts['2640']->id, 'debit' => 2000, 'credit' => 0],
        ['account_id' => $this->bankAccount->id, 'debit' => 0, 'credit' => 10000],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-01-31');

    expect($report['vat_to_pay'])->toBe(-2000.0); // Negative = refund
});

it('calculates total output VAT', function () {
    // Sales with 25% VAT
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-10',
        'description' => 'Försäljning 25%',
    ]);

    $voucher1->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 12500, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2610']->id, 'debit' => 0, 'credit' => 2500],
    ]);

    // Sales with 12% VAT
    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-15',
        'description' => 'Försäljning 12%',
    ]);

    $voucher2->transactions()->createMany([
        ['account_id' => $this->bankAccount->id, 'debit' => 11200, 'credit' => 0],
        ['account_id' => $this->revenueAccount->id, 'debit' => 0, 'credit' => 10000],
        ['account_id' => $this->vatAccounts['2620']->id, 'debit' => 0, 'credit' => 1200],
    ]);

    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-01-31');

    expect($report['total_output_vat'])->toBe(3700.0); // 2500 + 1200
});

it('returns zero values for empty period', function () {
    $service = new VatReportService($this->organization);
    $report = $service->calculate('2024-01-01', '2024-01-31');

    expect($report['output_vat_25'])->toBe(0.0)
        ->and($report['output_vat_12'])->toBe(0.0)
        ->and($report['output_vat_6'])->toBe(0.0)
        ->and($report['input_vat'])->toBe(0.0)
        ->and($report['vat_to_pay'])->toBe(0.0);
});

it('provides period labels for months', function () {
    $service = new VatReportService($this->organization);

    $periods = $service->getAvailablePeriods(2024, 'monthly');

    expect($periods)->toHaveCount(12)
        ->and($periods[0]['label'])->toBe('Januari 2024')
        ->and($periods[0]['start'])->toBe('2024-01-01')
        ->and($periods[0]['end'])->toBe('2024-01-31')
        ->and($periods[11]['label'])->toBe('December 2024');
});

it('provides period labels for quarters', function () {
    $service = new VatReportService($this->organization);

    $periods = $service->getAvailablePeriods(2024, 'quarterly');

    expect($periods)->toHaveCount(4)
        ->and($periods[0]['label'])->toBe('Kvartal 1 2024')
        ->and($periods[0]['start'])->toBe('2024-01-01')
        ->and($periods[0]['end'])->toBe('2024-03-31')
        ->and($periods[3]['label'])->toBe('Kvartal 4 2024');
});
