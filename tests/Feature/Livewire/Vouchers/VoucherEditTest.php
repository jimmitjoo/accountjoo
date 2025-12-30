<?php

use App\Livewire\Vouchers\VoucherEdit;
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

    $this->voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-06-15',
        'description' => 'Test verifikat',
    ]);

    Transaction::create([
        'voucher_id' => $this->voucher->id,
        'account_id' => $this->account1->id,
        'debit' => 1000,
        'credit' => 0,
    ]);

    Transaction::create([
        'voucher_id' => $this->voucher->id,
        'account_id' => $this->account2->id,
        'debit' => 0,
        'credit' => 1000,
    ]);

    $this->actingAs($this->user);
    session(['current_organization_id' => $this->organization->id]);
    session(['current_fiscal_year_id' => $this->fiscalYear->id]);
});

it('renders the voucher edit component', function () {
    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->assertStatus(200)
        ->assertSee('Redigera verifikat');
});

it('loads existing voucher data', function () {
    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->assertSet('date', '2024-06-15')
        ->assertSet('description', 'Test verifikat');
});

it('loads existing transactions', function () {
    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->assertSet('rows', function ($rows) {
            return count($rows) === 2 &&
                   $rows[0]['debit'] == 1000 &&
                   $rows[1]['credit'] == 1000;
        });
});

it('can update voucher description', function () {
    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->set('description', 'Uppdaterad beskrivning')
        ->call('save')
        ->assertRedirect(route('vouchers.index'));

    expect($this->voucher->fresh()->description)->toBe('Uppdaterad beskrivning');
});

it('can update transaction amounts', function () {
    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->set('rows.0.debit', 2000)
        ->set('rows.1.credit', 2000)
        ->call('save');

    $this->voucher->refresh();
    expect($this->voucher->totalDebit())->toBe(2000.0);
    expect($this->voucher->totalCredit())->toBe(2000.0);
});

it('can add new transaction rows', function () {
    $account3 = Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2640',
        'name' => 'Ingående moms',
        'type' => 'asset',
    ]);

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->set('rows.0.debit', 800)
        ->call('addRow')
        ->set('rows.2.account_id', $account3->id)
        ->set('rows.2.debit', 200)
        ->call('save');

    expect(Transaction::where('voucher_id', $this->voucher->id)->count())->toBe(3);
});

it('can remove transaction rows', function () {
    // Add a third transaction first
    Transaction::create([
        'voucher_id' => $this->voucher->id,
        'account_id' => $this->account1->id,
        'debit' => 500,
        'credit' => 0,
    ]);

    // Update credit to match new debit total
    Transaction::where('voucher_id', $this->voucher->id)
        ->where('account_id', $this->account2->id)
        ->update(['credit' => 1500]);

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher->fresh()])
        ->call('removeRow', 2)
        ->set('rows.1.credit', 1000)
        ->call('save');

    expect(Transaction::where('voucher_id', $this->voucher->id)->count())->toBe(2);
});

it('cannot save unbalanced changes', function () {
    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->set('rows.0.debit', 2000)
        ->call('save')
        ->assertHasErrors(['balance']);

    expect($this->voucher->fresh()->totalDebit())->toBe(1000.0);
});

it('cannot edit voucher in locked fiscal year', function () {
    $this->fiscalYear->update(['is_locked' => true]);

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->assertSee('låst');
});

it('can delete a voucher', function () {
    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->call('delete')
        ->assertRedirect(route('vouchers.index'));

    expect(Voucher::find($this->voucher->id))->toBeNull();
    expect(Transaction::where('voucher_id', $this->voucher->id)->count())->toBe(0);
});

it('cannot delete voucher in locked fiscal year', function () {
    $this->fiscalYear->update(['is_locked' => true]);

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->call('delete')
        ->assertHasErrors(['fiscal_year']);

    expect(Voucher::find($this->voucher->id))->not->toBeNull();
});

it('shows existing documents', function () {
    Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto.pdf',
        'path' => 'documents/1/1/kvitto.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->assertSee('kvitto.pdf');
});

it('can upload new documents to existing voucher', function () {
    Storage::fake('local');

    $file = UploadedFile::fake()->image('nytt_kvitto.jpg');

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->set('newDocuments', [$file])
        ->call('save');

    expect(Document::where('voucher_id', $this->voucher->id)->count())->toBe(1);
    expect(Document::first()->filename)->toBe('nytt_kvitto.jpg');
});

it('can delete existing documents', function () {
    Storage::fake('local');

    $document = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto.pdf',
        'path' => 'documents/1/1/kvitto.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->call('deleteDocument', $document->id);

    expect(Document::find($document->id))->toBeNull();
});

it('cannot delete documents in locked fiscal year', function () {
    $this->fiscalYear->update(['is_locked' => true]);

    $document = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto.pdf',
        'path' => 'documents/1/1/kvitto.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    Livewire::test(VoucherEdit::class, ['voucher' => $this->voucher])
        ->call('deleteDocument', $document->id)
        ->assertHasErrors(['fiscal_year']);

    expect(Document::find($document->id))->not->toBeNull();
});
