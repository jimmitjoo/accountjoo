<?php

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use App\Services\SieImportService;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
    $this->user->organizations()->attach($this->organization);

    $this->service = new SieImportService($this->organization);
});

it('parses SIE4 header information', function () {
    $content = <<<SIE
#FLAGGA 0
#FORMAT PC8
#SIETYP 4
#PROGRAM "OtherProgram" "2.0"
#GEN 20240215
#FNAMN "Importerat Bolag AB"
#ORGNR 5567891234
#RAR 0 20240101 20241231
SIE;

    $result = $this->service->parse($content);

    expect($result['header']['program'])->toBe('OtherProgram');
    expect($result['header']['sieType'])->toBe(4);
    expect($result['header']['companyName'])->toBe('Importerat Bolag AB');
    expect($result['header']['orgNumber'])->toBe('5567891234');
});

it('parses fiscal year from RAR', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#RAR 0 20240101 20241231
SIE;

    $result = $this->service->parse($content);

    expect($result['fiscalYear']['startDate'])->toBe('2024-01-01');
    expect($result['fiscalYear']['endDate'])->toBe('2024-12-31');
});

it('parses account plan', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
#KONTO 1930 "Företagskonto"
#KONTO 3010 "Försäljning varor"
SIE;

    $result = $this->service->parse($content);

    expect($result['accounts'])->toHaveCount(3);
    expect($result['accounts']['1510'])->toBe('Kundfordringar');
    expect($result['accounts']['1930'])->toBe('Företagskonto');
    expect($result['accounts']['3010'])->toBe('Försäljning varor');
});

it('parses vouchers with transactions', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#RAR 0 20240101 20241231
#VER "" 1 20240115 "Försäljning faktura 1001"
{
#TRANS 1510 {} 12500.00
#TRANS 3010 {} -10000.00
#TRANS 2610 {} -2500.00
}
SIE;

    $result = $this->service->parse($content);

    expect($result['vouchers'])->toHaveCount(1);
    expect($result['vouchers'][0]['number'])->toBe(1);
    expect($result['vouchers'][0]['date'])->toBe('2024-01-15');
    expect($result['vouchers'][0]['description'])->toBe('Försäljning faktura 1001');
    expect($result['vouchers'][0]['transactions'])->toHaveCount(3);
});

it('parses transaction amounts correctly', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#RAR 0 20240101 20241231
#VER "" 1 20240115 "Test"
{
#TRANS 1510 {} 12500.00
#TRANS 3010 {} -12500.00
}
SIE;

    $result = $this->service->parse($content);

    expect($result['vouchers'][0]['transactions'][0]['amount'])->toBe(12500.00);
    expect($result['vouchers'][0]['transactions'][1]['amount'])->toBe(-12500.00);
});

it('imports accounts into organization', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
#KONTO 3010 "Försäljning"
SIE;

    $this->service->import($content);

    expect(Account::where('organization_id', $this->organization->id)->count())->toBe(2);

    $account = Account::where('organization_id', $this->organization->id)
        ->where('number', '1510')
        ->first();

    expect($account->name)->toBe('Kundfordringar');
});

it('imports fiscal year', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#RAR 0 20240101 20241231
SIE;

    $this->service->import($content);

    $fiscalYear = FiscalYear::where('organization_id', $this->organization->id)->first();

    expect($fiscalYear)->not->toBeNull();
    expect($fiscalYear->start_date->format('Y-m-d'))->toBe('2024-01-01');
    expect($fiscalYear->end_date->format('Y-m-d'))->toBe('2024-12-31');
});

it('imports vouchers with transactions', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#RAR 0 20240101 20241231
#KONTO 1510 "Kundfordringar"
#KONTO 3010 "Försäljning"
#VER "" 1 20240115 "Test verifikat"
{
#TRANS 1510 {} 10000.00
#TRANS 3010 {} -10000.00
}
SIE;

    $this->service->import($content);

    $voucher = Voucher::where('organization_id', $this->organization->id)->first();

    expect($voucher)->not->toBeNull();
    expect($voucher->voucher_number)->toBe(1);
    expect($voucher->description)->toBe('Test verifikat');
    expect($voucher->transactions)->toHaveCount(2);
});

it('does not duplicate accounts on re-import', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
SIE;

    $this->service->import($content);
    $this->service->import($content);

    expect(Account::where('organization_id', $this->organization->id)
        ->where('number', '1510')
        ->count())->toBe(1);
});

it('updates existing account names on re-import', function () {
    Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Old Name',
        'type' => 'asset',
    ]);

    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "New Name"
SIE;

    $this->service->import($content);

    $account = Account::where('organization_id', $this->organization->id)
        ->where('number', '1510')
        ->first();

    expect($account->name)->toBe('New Name');
});

it('determines account type from number', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
#KONTO 2440 "Leverantörsskulder"
#KONTO 3010 "Försäljning"
#KONTO 4010 "Inköp"
SIE;

    $this->service->import($content);

    expect(Account::where('number', '1510')->first()->type)->toBe('asset');
    expect(Account::where('number', '2440')->first()->type)->toBe('liability');
    expect(Account::where('number', '3010')->first()->type)->toBe('revenue');
    expect(Account::where('number', '4010')->first()->type)->toBe('expense');
});

it('handles escaped quotes in strings', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Konto med \"citattecken\""
SIE;

    $result = $this->service->parse($content);

    expect($result['accounts']['1510'])->toBe('Konto med "citattecken"');
});

it('parses multiple vouchers', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#RAR 0 20240101 20241231
#VER "" 1 20240115 "Verifikat 1"
{
#TRANS 1510 {} 1000.00
#TRANS 3010 {} -1000.00
}
#VER "" 2 20240120 "Verifikat 2"
{
#TRANS 1510 {} 2000.00
#TRANS 3010 {} -2000.00
}
SIE;

    $result = $this->service->parse($content);

    expect($result['vouchers'])->toHaveCount(2);
    expect($result['vouchers'][0]['number'])->toBe(1);
    expect($result['vouchers'][1]['number'])->toBe(2);
});

it('validates SIE format', function () {
    $content = 'This is not a valid SIE file';

    expect(fn () => $this->service->import($content))
        ->toThrow(\InvalidArgumentException::class, 'Invalid SIE format');
});

it('returns import statistics', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#RAR 0 20240101 20241231
#KONTO 1510 "Kundfordringar"
#KONTO 3010 "Försäljning"
#VER "" 1 20240115 "Test"
{
#TRANS 1510 {} 1000.00
#TRANS 3010 {} -1000.00
}
SIE;

    $stats = $this->service->import($content);

    expect($stats['accounts_imported'])->toBe(2);
    expect($stats['vouchers_imported'])->toBe(1);
    expect($stats['transactions_imported'])->toBe(2);
});
