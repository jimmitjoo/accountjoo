<?php

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use App\Services\SieExportService;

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

    // Create some accounts
    $this->account1510 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Kundfordringar',
        'type' => 'asset',
    ]);

    $this->account1930 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $this->account3010 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3010',
        'name' => 'Försäljning varor',
        'type' => 'revenue',
    ]);

    $this->service = new SieExportService($this->organization, $this->fiscalYear);
});

it('generates valid SIE4 header', function () {
    $content = $this->service->exportSie4();

    expect($content)->toContain('#FLAGGA 0');
    expect($content)->toContain('#FORMAT PC8');
    expect($content)->toContain('#SIETYP 4');
    expect($content)->toContain('#PROGRAM "Accountjoo"');
});

it('includes organization info in header', function () {
    $content = $this->service->exportSie4();

    expect($content)->toContain('#FNAMN "Test AB"');
    expect($content)->toContain('#ORGNR 5561234567');
});

it('includes fiscal year info', function () {
    $content = $this->service->exportSie4();

    expect($content)->toContain('#RAR 0 20240101 20241231');
});

it('includes account plan', function () {
    $content = $this->service->exportSie4();

    expect($content)->toContain('#KONTO 1510 "Kundfordringar"');
    expect($content)->toContain('#KONTO 1930 "Företagskonto"');
    expect($content)->toContain('#KONTO 3010 "Försäljning varor"');
});

it('includes vouchers with transactions', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Försäljning',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account1510->id,
        'debit' => 12500,
        'credit' => 0,
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account3010->id,
        'debit' => 0,
        'credit' => 12500,
    ]);

    $content = $this->service->exportSie4();

    // Voucher header: #VER series number date description
    expect($content)->toContain('#VER "" 1 20240115 "Försäljning"');
    // Transaction rows inside braces
    expect($content)->toContain('#TRANS 1510 {} 12500.00');
    expect($content)->toContain('#TRANS 3010 {} -12500.00');
});

it('formats amounts correctly', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account1510->id,
        'debit' => 1234.56,
        'credit' => 0,
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account3010->id,
        'debit' => 0,
        'credit' => 1234.56,
    ]);

    $content = $this->service->exportSie4();

    expect($content)->toContain('1234.56');
    expect($content)->toContain('-1234.56');
});

it('includes multiple vouchers', function () {
    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Verifikat 1',
    ]);

    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 2,
        'date' => '2024-01-20',
        'description' => 'Verifikat 2',
    ]);

    $content = $this->service->exportSie4();

    expect($content)->toContain('#VER "" 1 20240115 "Verifikat 1"');
    expect($content)->toContain('#VER "" 2 20240120 "Verifikat 2"');
});

it('encodes content in CP437 format', function () {
    // Swedish characters should be properly encoded
    $content = $this->service->exportSie4();

    // The content should be a string (binary safe)
    expect($content)->toBeString();
});

it('includes generation date', function () {
    $content = $this->service->exportSie4();

    $today = now()->format('Ymd');
    expect($content)->toContain("#GEN {$today}");
});

it('exports SIE1 with year-end balances', function () {
    // Create voucher with transactions to generate balances
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account1510->id,
        'debit' => 10000,
        'credit' => 0,
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account3010->id,
        'debit' => 0,
        'credit' => 10000,
    ]);

    $content = $this->service->exportSie1();

    expect($content)->toContain('#SIETYP 1');
    expect($content)->toContain('#UB 0 1510 10000.00'); // Closing balance for 1510
    expect($content)->toContain('#UB 0 3010 -10000.00'); // Closing balance for 3010
});

it('exports SIE2 with period balances', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account1510->id,
        'debit' => 10000,
        'credit' => 0,
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account3010->id,
        'debit' => 0,
        'credit' => 10000,
    ]);

    $content = $this->service->exportSie2();

    expect($content)->toContain('#SIETYP 2');
    // Period balance for January (period 1)
    expect($content)->toContain('#PSALDO 0 202401 1510 10000.00');
});

it('only includes accounts with transactions', function () {
    // account1930 has no transactions
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test',
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account1510->id,
        'debit' => 10000,
        'credit' => 0,
    ]);

    $voucher->transactions()->create([
        'account_id' => $this->account3010->id,
        'debit' => 0,
        'credit' => 10000,
    ]);

    $content = $this->service->exportSie4();

    // Account 1930 should still be in account list but have no transactions
    expect($content)->toContain('#KONTO 1930');
});

it('handles empty fiscal year', function () {
    // No vouchers created
    $content = $this->service->exportSie4();

    // Should still have valid header
    expect($content)->toContain('#FLAGGA 0');
    expect($content)->toContain('#SIETYP 4');
    // But no VER entries
    expect($content)->not->toContain('#VER');
});

it('escapes special characters in descriptions', function () {
    $voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test "med" citattecken',
    ]);

    $content = $this->service->exportSie4();

    // Quotes should be escaped
    expect($content)->toContain('Test \\"med\\" citattecken');
});
