<?php

use App\Models\Account;
use App\Models\Document;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Voucher;

beforeEach(function () {
    $this->organization = Organization::create([
        'name' => 'Test AB',
        'org_number' => '556123-4567',
    ]);

    $this->fiscalYear = FiscalYear::create([
        'organization_id' => $this->organization->id,
        'name' => '2024',
        'start_date' => '2024-01-01',
        'end_date' => '2024-12-31',
    ]);

    $this->voucher = Voucher::create([
        'organization_id' => $this->organization->id,
        'fiscal_year_id' => $this->fiscalYear->id,
        'voucher_number' => 1,
        'date' => '2024-01-15',
        'description' => 'Test voucher',
    ]);
});

it('can create a document', function () {
    $document = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto.pdf',
        'path' => 'documents/2024/01/kvitto.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    expect($document)->toBeInstanceOf(Document::class);
    expect($document->filename)->toBe('kvitto.pdf');
    expect($document->path)->toBe('documents/2024/01/kvitto.pdf');
    expect($document->mime_type)->toBe('application/pdf');
    expect($document->size)->toBe(12345);
});

it('belongs to a voucher', function () {
    $document = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto.pdf',
        'path' => 'documents/2024/01/kvitto.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    expect($document->voucher)->toBeInstanceOf(Voucher::class);
    expect($document->voucher->id)->toBe($this->voucher->id);
});

it('can have ocr text', function () {
    $document = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto.pdf',
        'path' => 'documents/2024/01/kvitto.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
        'ocr_text' => 'ICA Supermarket\n2024-01-15\nTotalt: 234,00 kr',
    ]);

    expect($document->ocr_text)->toContain('ICA Supermarket');
    expect($document->ocr_text)->toContain('234,00 kr');
});

it('can track ocr processing time', function () {
    $document = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto.pdf',
        'path' => 'documents/2024/01/kvitto.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
        'ocr_processed_at' => now(),
    ]);

    expect($document->ocr_processed_at)->not->toBeNull();
});

it('knows if it has been ocr processed', function () {
    $unprocessed = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'unprocessed.pdf',
        'path' => 'documents/unprocessed.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    $processed = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'processed.pdf',
        'path' => 'documents/processed.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
        'ocr_processed_at' => now(),
    ]);

    expect($unprocessed->isOcrProcessed())->toBeFalse();
    expect($processed->isOcrProcessed())->toBeTrue();
});

it('can have multiple documents per voucher', function () {
    Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto1.pdf',
        'path' => 'documents/kvitto1.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'kvitto2.jpg',
        'path' => 'documents/kvitto2.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 54321,
    ]);

    expect($this->voucher->documents()->count())->toBe(2);
});

it('can determine if file is an image', function () {
    $pdf = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'doc.pdf',
        'path' => 'documents/doc.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    $jpeg = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'image.jpg',
        'path' => 'documents/image.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 54321,
    ]);

    $png = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'image.png',
        'path' => 'documents/image.png',
        'mime_type' => 'image/png',
        'size' => 54321,
    ]);

    expect($pdf->isImage())->toBeFalse();
    expect($jpeg->isImage())->toBeTrue();
    expect($png->isImage())->toBeTrue();
});

it('can determine if file is a pdf', function () {
    $pdf = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'doc.pdf',
        'path' => 'documents/doc.pdf',
        'mime_type' => 'application/pdf',
        'size' => 12345,
    ]);

    $jpeg = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'image.jpg',
        'path' => 'documents/image.jpg',
        'mime_type' => 'image/jpeg',
        'size' => 54321,
    ]);

    expect($pdf->isPdf())->toBeTrue();
    expect($jpeg->isPdf())->toBeFalse();
});

it('formats file size in human readable format', function () {
    $small = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'small.pdf',
        'path' => 'documents/small.pdf',
        'mime_type' => 'application/pdf',
        'size' => 512,
    ]);

    $medium = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'medium.pdf',
        'path' => 'documents/medium.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024 * 500,
    ]);

    $large = Document::create([
        'voucher_id' => $this->voucher->id,
        'filename' => 'large.pdf',
        'path' => 'documents/large.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024 * 1024 * 2,
    ]);

    expect($small->humanReadableSize())->toBe('512 B');
    expect($medium->humanReadableSize())->toBe('500 KB');
    expect($large->humanReadableSize())->toBe('2 MB');
});
