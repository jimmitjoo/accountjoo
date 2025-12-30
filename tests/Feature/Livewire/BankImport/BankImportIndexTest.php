<?php

use App\Livewire\BankImport\BankImportIndex;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);
    $this->user->organizations()->attach($this->organization);

    session(['current_organization_id' => $this->organization->id]);
    $this->actingAs($this->user);
});

it('renders the bank import page', function () {
    Livewire::test(BankImportIndex::class)
        ->assertStatus(200)
        ->assertSee('Bankimport');
});

it('can upload a CSV file', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;Test;Annat;1000,00;5000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->assertSet('step', 'preview')
        ->assertCount('transactions', 1);
});

it('detects bank format from uploaded file', function () {
    $file = UploadedFile::fake()->createWithContent(
        'swedbank.csv',
        "* Transaktioner Period 2024-01-01–2024-01-31 Skapad 2024-02-01 10:00 CET\nRadnummer,Clearingnummer,Kontonummer,Produkt,Valuta,Bokföringsdag,Transaktionsdag,Valutadag,Referens,Beskrivning,Belopp,Bokfört saldo\n1,81695,9840415146,\"Företagskonto\",SEK,2024-01-30,2024-01-30,2024-01-30,\"Test\",\"Test\",-5000.00,45000.00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->assertSet('detectedFormat', 'swedbank');
});

it('shows parsed transactions in preview', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;LEVERANTÖR AB;Betalning;-5000,00;10000,00\n2024-01-29;2024-01-29;KUND AB;Inbetalning;15000,00;15000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->assertSee('LEVERANTÖR AB')
        ->assertSee('KUND AB')
        ->assertSee('-5 000,00')
        ->assertSee('15 000,00');
});

it('shows error for invalid file format', function () {
    $file = UploadedFile::fake()->createWithContent(
        'invalid.csv',
        'invalid content here'
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->assertHasErrors(['csvFile'])
        ->assertSee('Kunde inte tolka filen');
});

it('can go back from preview to upload', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;Test;Annat;1000,00;5000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->assertSet('step', 'preview')
        ->call('resetUpload')
        ->assertSet('step', 'upload')
        ->assertSet('transactions', []);
});

it('separates incoming and outgoing transactions', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;INBETALNING;Bankgiro;5000,00;15000,00\n2024-01-29;2024-01-29;UTBETALNING;Betalning;-3000,00;10000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->assertSet('step', 'preview');

    // The component should have computed properties for incoming/outgoing
});

it('calculates totals for transactions', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;A;Bankgiro;5000,00;15000,00\n2024-01-29;2024-01-29;B;Betalning;-3000,00;10000,00"
    );

    $component = Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile');

    expect($component->get('totalIncoming'))->toBe(5000.0);
    expect($component->get('totalOutgoing'))->toBe(-3000.0);
});

it('allows selecting transactions for import', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;Test;Annat;1000,00;5000,00\n2024-01-29;2024-01-29;Test2;Annat;2000,00;4000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->call('toggleTransaction', 0)
        ->assertCount('selectedTransactions', 1);
});

it('can select all transactions', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;Test;Annat;1000,00;5000,00\n2024-01-29;2024-01-29;Test2;Annat;2000,00;4000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->call('selectAll')
        ->assertCount('selectedTransactions', 2);
});

it('can deselect all transactions', function () {
    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;Test;Annat;1000,00;5000,00\n2024-01-29;2024-01-29;Test2;Annat;2000,00;4000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->call('selectAll')
        ->call('deselectAll')
        ->assertCount('selectedTransactions', 0);
});

it('finds invoice matches for incoming payments', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Acme AB',
        'email' => 'acme@example.com',
    ]);

    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $customer->id,
        'invoice_number' => 1001,
        'ocr_number' => '10012',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);
    $invoice->lines()->create([
        'description' => 'Konsulttjänster',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;BG inbetalning;Bankgiro;12500,00;50000,00"
    );

    $component = Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile');

    // Should have invoice matches for the first transaction
    $matches = $component->get('invoiceMatches');
    expect($matches)->toHaveKey(0);
    expect($matches[0])->toHaveCount(1);
});

it('shows matched invoice in preview', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Acme AB',
        'email' => 'acme@example.com',
    ]);

    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $customer->id,
        'invoice_number' => 1001,
        'ocr_number' => '10012',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);
    $invoice->lines()->create([
        'description' => 'Konsulttjänster',
        'quantity' => 1,
        'unit_price' => 10000,
        'vat_rate' => 25,
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;BG OCR 10012;Bankgiro;12500,00;50000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->assertSee('Faktura #1001')
        ->assertSee('Acme AB');
});

it('can assign invoice to transaction', function () {
    $customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Acme AB',
        'email' => 'acme@example.com',
    ]);

    $invoice = Invoice::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $customer->id,
        'invoice_number' => 1001,
        'ocr_number' => '10012',
        'invoice_date' => '2024-01-15',
        'due_date' => '2024-02-15',
        'status' => 'sent',
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;BG inbetalning;Bankgiro;12500,00;50000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->call('assignInvoice', 0, $invoice->id)
        ->assertSet("transactionAssignments.0.invoice_id", $invoice->id);
});

it('can book selected transactions', function () {
    // Create fiscal year
    \App\Models\FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => 'Räkenskapsår 2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    // Create required accounts
    \App\Models\Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);
    \App\Models\Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Kundfordringar',
        'type' => 'asset',
    ]);
    \App\Models\Account::create([
        'organization_id' => $this->organization->id,
        'number' => '2440',
        'name' => 'Leverantörsskulder',
        'type' => 'liability',
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;Inbetalning;Bankgiro;5000,00;50000,00\n2024-01-29;2024-01-29;Utbetalning;Betalning;-3000,00;45000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->call('toggleTransaction', 0)
        ->call('toggleTransaction', 1)
        ->call('bookSelected')
        ->assertSet('step', 'completed')
        ->assertSee('2 transaktioner har bokförts');

    // Verify vouchers were created
    expect(\App\Models\Voucher::count())->toBe(2);
});

it('books only selected transactions', function () {
    // Create fiscal year
    \App\Models\FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => 'Räkenskapsår 2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    // Create required accounts
    \App\Models\Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1930',
        'name' => 'Företagskonto',
        'type' => 'asset',
    ]);
    \App\Models\Account::create([
        'organization_id' => $this->organization->id,
        'number' => '1510',
        'name' => 'Kundfordringar',
        'type' => 'asset',
    ]);

    $file = UploadedFile::fake()->createWithContent(
        'bank.csv',
        "Bokförd;Valutadatum;Text;Typ;Insättningar/uttag;Bokfört saldo\n2024-01-30;2024-01-30;A;Bankgiro;5000,00;50000,00\n2024-01-29;2024-01-29;B;Bankgiro;3000,00;45000,00"
    );

    Livewire::test(BankImportIndex::class)
        ->set('csvFile', $file)
        ->call('processFile')
        ->call('toggleTransaction', 0) // Only select first
        ->call('bookSelected')
        ->assertSee('1 transaktion har bokförts');

    expect(\App\Models\Voucher::count())->toBe(1);
});
