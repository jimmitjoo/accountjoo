<?php

use App\Livewire\Sie\SieIndex;
use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\UploadedFile;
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

    session(['current_organization_id' => $this->organization->id]);
    $this->actingAs($this->user);
});

it('renders the SIE page', function () {
    Livewire::test(SieIndex::class)
        ->assertStatus(200)
        ->assertSee('SIE Import/Export');
});

it('shows available fiscal years for export', function () {
    Livewire::test(SieIndex::class)
        ->assertSee('Räkenskapsår 2024');
});

it('can select SIE export type', function () {
    Livewire::test(SieIndex::class)
        ->set('exportType', 'sie4')
        ->assertSet('exportType', 'sie4');
});

it('exports SIE4 file', function () {
    Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Kundfordringar',
        'type' => 'asset',
    ]);

    $response = Livewire::test(SieIndex::class)
        ->set('selectedFiscalYearId', $this->fiscalYear->id)
        ->set('exportType', 'sie4')
        ->call('export');

    // Should trigger download
    expect($response->effects['download'])->not->toBeNull();
});

it('exports SIE1 file', function () {
    $response = Livewire::test(SieIndex::class)
        ->set('selectedFiscalYearId', $this->fiscalYear->id)
        ->set('exportType', 'sie1')
        ->call('export');

    expect($response->effects['download'])->not->toBeNull();
});

it('exports SIE2 file', function () {
    $response = Livewire::test(SieIndex::class)
        ->set('selectedFiscalYearId', $this->fiscalYear->id)
        ->set('exportType', 'sie2')
        ->call('export');

    expect($response->effects['download'])->not->toBeNull();
});

it('requires fiscal year selection for export', function () {
    Livewire::test(SieIndex::class)
        ->set('selectedFiscalYearId', null)
        ->call('export')
        ->assertHasErrors(['selectedFiscalYearId']);
});

it('can upload SIE file for import', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
SIE;

    $file = UploadedFile::fake()->createWithContent('import.se', $content);

    Livewire::test(SieIndex::class)
        ->set('importFile', $file)
        ->call('preview')
        ->assertSet('previewMode', true);
});

it('shows preview of import data', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
#KONTO 3010 "Försäljning"
SIE;

    $file = UploadedFile::fake()->createWithContent('import.se', $content);

    Livewire::test(SieIndex::class)
        ->set('importFile', $file)
        ->call('preview')
        ->assertSee('Kundfordringar')
        ->assertSee('Försäljning')
        ->assertSee('2 konton');
});

it('can confirm and execute import', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
SIE;

    $file = UploadedFile::fake()->createWithContent('import.se', $content);

    Livewire::test(SieIndex::class)
        ->set('importFile', $file)
        ->call('preview')
        ->call('confirmImport')
        ->assertSee('Importen slutförd');

    expect(Account::where('organization_id', $this->organization->id)
        ->where('number', '1510')
        ->exists())->toBeTrue();
});

it('shows import statistics after import', function () {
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

    $file = UploadedFile::fake()->createWithContent('import.se', $content);

    Livewire::test(SieIndex::class)
        ->set('importFile', $file)
        ->call('preview')
        ->call('confirmImport')
        ->assertSee('2 konton')
        ->assertSee('1 verifikat');
});

it('can cancel import preview', function () {
    $content = <<<SIE
#FLAGGA 0
#SIETYP 4
#KONTO 1510 "Kundfordringar"
SIE;

    $file = UploadedFile::fake()->createWithContent('import.se', $content);

    Livewire::test(SieIndex::class)
        ->set('importFile', $file)
        ->call('preview')
        ->assertSet('previewMode', true)
        ->call('cancelImport')
        ->assertSet('previewMode', false);
});

it('shows error for invalid SIE file', function () {
    $file = UploadedFile::fake()->createWithContent('invalid.se', 'Not a valid SIE file');

    Livewire::test(SieIndex::class)
        ->set('importFile', $file)
        ->call('preview')
        ->assertHasErrors(['importFile']);
});
