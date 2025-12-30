<?php

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use App\Services\AnnualReportService;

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

    // Create standard accounts
    $this->accounts = [
        // Assets
        '1930' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '1930',
            'name' => 'Företagskonto',
            'type' => 'asset',
        ]),
        '1510' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '1510',
            'name' => 'Kundfordringar',
            'type' => 'asset',
        ]),
        // Liabilities
        '2440' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2440',
            'name' => 'Leverantörsskulder',
            'type' => 'liability',
        ]),
        // Equity
        '2081' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2081',
            'name' => 'Aktiekapital',
            'type' => 'equity',
        ]),
        '2091' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2091',
            'name' => 'Balanserad vinst eller förlust',
            'type' => 'equity',
        ]),
        '2099' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '2099',
            'name' => 'Årets resultat',
            'type' => 'equity',
        ]),
        // Revenue
        '3010' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '3010',
            'name' => 'Försäljning',
            'type' => 'revenue',
        ]),
        // Expenses
        '5010' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '5010',
            'name' => 'Lokalhyra',
            'type' => 'expense',
        ]),
        '7010' => Account::create([
            'organization_id' => $this->organization->id,
            'number' => '7010',
            'name' => 'Löner',
            'type' => 'expense',
        ]),
    ];
});

it('calculates net sales (nettoomsättning)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 100000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 100000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $incomeStatement = $service->getIncomeStatement();

    expect($incomeStatement['net_sales'])->toBe(100000.0);
});

it('calculates operating expenses (rörelsekostnader)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Kostnader',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->accounts['5010']->id, 'debit' => 10000, 'credit' => 0],
        ['account_id' => $this->accounts['7010']->id, 'debit' => 30000, 'credit' => 0],
        ['account_id' => $this->accounts['1930']->id, 'debit' => 0, 'credit' => 40000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $incomeStatement = $service->getIncomeStatement();

    expect($incomeStatement['operating_expenses'])->toBe(40000.0);
});

it('calculates operating result (rörelseresultat)', function () {
    // Revenue
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Försäljning',
    ]);

    $voucher1->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 100000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 100000],
    ]);

    // Expenses
    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-20',
        'description' => 'Kostnader',
    ]);

    $voucher2->transactions()->createMany([
        ['account_id' => $this->accounts['5010']->id, 'debit' => 30000, 'credit' => 0],
        ['account_id' => $this->accounts['1930']->id, 'debit' => 0, 'credit' => 30000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $incomeStatement = $service->getIncomeStatement();

    expect($incomeStatement['operating_result'])->toBe(70000.0);
});

it('calculates year result (årets resultat)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 100000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 100000],
    ]);

    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-20',
        'description' => 'Kostnader',
    ]);

    $voucher2->transactions()->createMany([
        ['account_id' => $this->accounts['7010']->id, 'debit' => 40000, 'credit' => 0],
        ['account_id' => $this->accounts['1930']->id, 'debit' => 0, 'credit' => 40000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $incomeStatement = $service->getIncomeStatement();

    expect($incomeStatement['year_result'])->toBe(60000.0);
});

it('calculates total assets (summa tillgångar)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Inbetalning',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 50000, 'credit' => 0],
        ['account_id' => $this->accounts['1510']->id, 'debit' => 25000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 75000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $balanceSheet = $service->getBalanceSheet();

    expect($balanceSheet['total_assets'])->toBe(75000.0);
});

it('calculates total equity (summa eget kapital)', function () {
    // Initial equity (aktiekapital)
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-01',
        'description' => 'Aktiekapital',
    ]);

    $voucher1->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 25000, 'credit' => 0],
        ['account_id' => $this->accounts['2081']->id, 'debit' => 0, 'credit' => 25000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $balanceSheet = $service->getBalanceSheet();

    expect($balanceSheet['share_capital'])->toBe(25000.0);
});

it('calculates total liabilities (summa skulder)', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Leverantörsskuld',
    ]);

    $voucher->transactions()->createMany([
        ['account_id' => $this->accounts['5010']->id, 'debit' => 15000, 'credit' => 0],
        ['account_id' => $this->accounts['2440']->id, 'debit' => 0, 'credit' => 15000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $balanceSheet = $service->getBalanceSheet();

    expect($balanceSheet['total_liabilities'])->toBe(15000.0);
});

it('verifies balance sheet balances (tillgångar = eget kapital + skulder)', function () {
    // Initial equity
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-01',
        'description' => 'Aktiekapital',
    ]);

    $voucher1->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 25000, 'credit' => 0],
        ['account_id' => $this->accounts['2081']->id, 'debit' => 0, 'credit' => 25000],
    ]);

    // Revenue
    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
        'description' => 'Försäljning',
    ]);

    $voucher2->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 50000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 50000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $balanceSheet = $service->getBalanceSheet();
    $incomeStatement = $service->getIncomeStatement();

    $totalEquityAndLiabilities = $balanceSheet['total_equity'] + $incomeStatement['year_result'] + $balanceSheet['total_liabilities'];

    expect($balanceSheet['total_assets'])->toBe($totalEquityAndLiabilities);
});

it('returns company information', function () {
    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $info = $service->getCompanyInfo();

    expect($info['name'])->toBe('Test AB')
        ->and($info['org_number'])->toBe('556123-4567')
        ->and($info['fiscal_year_start'])->toBe('2024-01-01')
        ->and($info['fiscal_year_end'])->toBe('2024-12-31');
});

it('calculates key ratios (nyckeltal)', function () {
    // Initial equity
    $voucher1 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-01',
        'description' => 'Aktiekapital',
    ]);

    $voucher1->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 50000, 'credit' => 0],
        ['account_id' => $this->accounts['2081']->id, 'debit' => 0, 'credit' => 50000],
    ]);

    // Revenue
    $voucher2 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-06-15',
        'description' => 'Försäljning',
    ]);

    $voucher2->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 100000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 100000],
    ]);

    // Expenses
    $voucher3 = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 3,
        'date' => '2024-06-20',
        'description' => 'Kostnader',
    ]);

    $voucher3->transactions()->createMany([
        ['account_id' => $this->accounts['7010']->id, 'debit' => 60000, 'credit' => 0],
        ['account_id' => $this->accounts['1930']->id, 'debit' => 0, 'credit' => 60000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $ratios = $service->getKeyRatios();

    // Profit margin = Year result / Net sales * 100 = 40000 / 100000 * 100 = 40%
    expect($ratios['profit_margin'])->toBe(40.0);

    // Equity ratio = Equity / Total assets * 100
    // Equity = 50000 (share capital) + 40000 (year result) = 90000
    // Assets = 50000 + 100000 - 60000 = 90000
    // Ratio = 90000 / 90000 * 100 = 100%
    expect($ratios['equity_ratio'])->toBe(100.0);
});

it('generates K2 annual report structure', function () {
    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $report = $service->generateK2Report();

    expect($report)->toHaveKeys([
        'company_info',
        'income_statement',
        'balance_sheet',
        'key_ratios',
    ]);
});

it('only includes transactions from the fiscal year', function () {
    // Previous year fiscal year
    $previousYear = FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => 'Räkenskapsår 2023',
        'start_date' => '2023-01-01',
        'end_date' => '2023-12-31',
    ]);

    // Transaction in previous year
    $voucherPrev = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $previousYear->id,
        'voucher_number' => 1,
        'date' => '2023-06-15',
        'description' => 'Previous year',
    ]);

    $voucherPrev->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 999999, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 999999],
    ]);

    // Transaction in current year
    $voucherCurrent = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Current year',
    ]);

    $voucherCurrent->transactions()->createMany([
        ['account_id' => $this->accounts['1930']->id, 'debit' => 50000, 'credit' => 0],
        ['account_id' => $this->accounts['3010']->id, 'debit' => 0, 'credit' => 50000],
    ]);

    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $incomeStatement = $service->getIncomeStatement();

    expect($incomeStatement['net_sales'])->toBe(50000.0);
});

it('handles empty fiscal year', function () {
    $service = new AnnualReportService($this->organization, $this->fiscalYear);
    $incomeStatement = $service->getIncomeStatement();
    $balanceSheet = $service->getBalanceSheet();

    expect($incomeStatement['net_sales'])->toBe(0.0)
        ->and($incomeStatement['year_result'])->toBe(0.0)
        ->and($balanceSheet['total_assets'])->toBe(0.0);
});
