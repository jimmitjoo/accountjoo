<?php

use App\Services\OcrService;

beforeEach(function () {
    $this->ocrService = new OcrService();
});

it('extracts date in YYYY-MM-DD format', function () {
    $text = "Kvitto\n2024-06-15\nTotalt: 100,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['date'])->toBe('2024-06-15');
});

it('extracts date in slash format and normalizes it', function () {
    $text = "Kvitto\n15/06/2024\nTotalt: 100,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['date'])->toBe('2024-06-15');
});

it('extracts date in dot format and normalizes it', function () {
    $text = "Kvitto\n15.06.2024\nTotalt: 100,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['date'])->toBe('2024-06-15');
});

it('extracts total amount with "Totalt" keyword', function () {
    $text = "Kvitto\nTotalt: 1 234,56 SEK";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['amount'])->toBe(1234.56);
});

it('extracts total amount with "Att betala" keyword', function () {
    $text = "Kvitto\nAtt betala: 999,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['amount'])->toBe(999.0);
});

it('extracts total amount with "Summa" keyword', function () {
    $text = "Kvitto\nSumma 500,50";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['amount'])->toBe(500.50);
});

it('extracts amount with SEK suffix', function () {
    $text = "Pris: 250,00 SEK";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['amount'])->toBe(250.0);
});

it('extracts VAT amount with "Moms" keyword', function () {
    $text = "Totalt: 1 000,00\nMoms: 200,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['vat'])->toBe(200.0);
});

it('extracts VAT amount with "Varav moms" keyword', function () {
    $text = "Totalt: 1 250,00\nVarav moms: 250,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['vat'])->toBe(250.0);
});

it('extracts supplier from first line', function () {
    $text = "ICA Maxi Lindhagen\nKvitto\nDatum: 2024-06-15\nTotalt: 500,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['supplier'])->toBe('ICA Maxi Lindhagen');
});

it('extracts organization number', function () {
    $text = "Företag AB\nOrg.nr: 556123-4567\nTotalt: 100,00";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['org_number'])->toBe('556123-4567');
});

it('handles amount with thousand separator', function () {
    $text = "Totalt: 12 345,67 SEK";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['amount'])->toBe(12345.67);
});

it('stores raw text in result', function () {
    $text = "Some OCR text";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['raw_text'])->toBe('Some OCR text');
});

it('returns null for missing fields', function () {
    $text = "Random text without any data";

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['date'])->toBeNull();
    expect($data['amount'])->toBeNull();
    expect($data['vat'])->toBeNull();
});

it('parses complete Swedish receipt', function () {
    $text = <<<EOT
Willys Odenplan
Odengatan 45
113 51 Stockholm
Org.nr: 556100-1234

Datum: 2024-06-15

Mjölk              29,90
Bröd               35,00
Ost               125,50

Summa             190,40
Varav moms:        38,08

Kort ****1234
EOT;

    $data = $this->ocrService->parseReceiptData($text);

    expect($data['date'])->toBe('2024-06-15');
    expect($data['amount'])->toBe(190.40);
    expect($data['vat'])->toBe(38.08);
    expect($data['supplier'])->toBe('Willys Odenplan');
    expect($data['org_number'])->toBe('556100-1234');
});
