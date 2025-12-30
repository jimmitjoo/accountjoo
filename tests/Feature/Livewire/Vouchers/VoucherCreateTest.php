<?php

use App\Livewire\Vouchers\VoucherCreate;
use App\Models\Account;
use App\Models\Document;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    $this->account1 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);

    $this->account2 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '3011',
        'name' => 'Försäljning tjänster',
        'type' => 'revenue',
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
});

it('renders the voucher create component', function () {
    Livewire::test(VoucherCreate::class)
        ->assertStatus(200)
        ->assertSee('Nytt verifikat');
});

it('shows available accounts', function () {
    Livewire::test(VoucherCreate::class)
        ->assertSee('1930')
        ->assertSee('Företagskonto');
});

it('can add transaction rows', function () {
    Livewire::test(VoucherCreate::class)
        ->call('addRow')
        ->call('addRow')
        ->assertSet('rows', function ($rows) {
            return count($rows) === 4; // 2 default + 2 added
        });
});

it('can remove transaction rows', function () {
    Livewire::test(VoucherCreate::class)
        ->call('addRow')
        ->call('removeRow', 0)
        ->assertSet('rows', function ($rows) {
            return count($rows) === 2;
        });
});

it('calculates total debit and credit', function () {
    Livewire::test(VoucherCreate::class)
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->assertSet('totalDebit', 1000.0)
        ->assertSet('totalCredit', 1000.0);
});

it('shows balanced status when debit equals credit', function () {
    Livewire::test(VoucherCreate::class)
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->assertSet('isBalanced', true);
});

it('shows unbalanced status when debit does not equal credit', function () {
    Livewire::test(VoucherCreate::class)
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 500)
        ->assertSet('isBalanced', false);
});

it('can save a balanced voucher', function () {
    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('description', 'Test verifikat')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1250)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1250)
        ->call('save')
        ->assertRedirect(route('vouchers.index'));

    expect(Voucher::count())->toBe(1);
    expect(Transaction::count())->toBe(2);
    
    $voucher = Voucher::first();
    expect($voucher->description)->toBe('Test verifikat');
    expect($voucher->totalDebit())->toBe(1250.0);
});

it('cannot save an unbalanced voucher', function () {
    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('description', 'Test verifikat')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 500)
        ->call('save')
        ->assertHasErrors(['balance']);

    expect(Voucher::count())->toBe(0);
});

it('validates that date is within fiscal year', function () {
    Livewire::test(VoucherCreate::class)
        ->set('date', '2023-06-15') // Outside fiscal year
        ->set('description', 'Test')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->call('save')
        ->assertHasErrors(['date']);

    expect(Voucher::count())->toBe(0);
});

it('requires at least two transaction rows', function () {
    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->call('removeRow', 1)
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->call('save')
        ->assertHasErrors(['rows']);

    expect(Voucher::count())->toBe(0);
});

it('auto-generates voucher number', function () {
    Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 5,
        'date' => '2024-01-15',
    ]);

    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->call('save');

    $newVoucher = Voucher::latest('id')->first();
    expect($newVoucher->voucher_number)->toBe(6);
});

it('cannot save to locked fiscal year', function () {
    $this->fiscalYear->update(['is_locked' => true]);

    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->call('save')
        ->assertHasErrors(['fiscal_year']);

    expect(Voucher::count())->toBe(0);
});

it('can upload documents with voucher', function () {
    Storage::fake('local');

    $file = UploadedFile::fake()->image('kvitto.jpg', 800, 600);

    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('description', 'Med kvitto')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->set('documents', [$file])
        ->call('save')
        ->assertRedirect(route('vouchers.index'));

    expect(Voucher::count())->toBe(1);
    expect(Document::count())->toBe(1);

    $document = Document::first();
    expect($document->filename)->toBe('kvitto.jpg');
    expect($document->mime_type)->toBe('image/jpeg');
    expect($document->path)->not()->toBeNull();
});

it('can upload multiple documents', function () {
    Storage::fake('local');

    $file1 = UploadedFile::fake()->image('kvitto1.jpg');
    $file2 = UploadedFile::fake()->create('faktura.pdf', 100, 'application/pdf');

    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->set('documents', [$file1, $file2])
        ->call('save');

    expect(Document::count())->toBe(2);
});

it('validates document file types', function () {
    Storage::fake('local');

    $file = UploadedFile::fake()->create('virus.exe', 100, 'application/x-msdownload');

    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->set('documents', [$file])
        ->call('save')
        ->assertHasErrors(['documents.0']);

    expect(Document::count())->toBe(0);
});

it('saves voucher without documents if none provided', function () {
    Livewire::test(VoucherCreate::class)
        ->set('date', '2024-06-15')
        ->set('rows.0.account_id', $this->account1->id)
        ->set('rows.0.debit', 1000)
        ->set('rows.1.account_id', $this->account2->id)
        ->set('rows.1.credit', 1000)
        ->call('save')
        ->assertRedirect(route('vouchers.index'));

    expect(Voucher::count())->toBe(1);
    expect(Document::count())->toBe(0);
});
