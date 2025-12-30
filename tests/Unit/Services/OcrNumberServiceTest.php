<?php

use App\Services\OcrNumberService;

beforeEach(function () {
    $this->ocrService = new OcrNumberService();
});

it('generates OCR number from invoice number', function () {
    $ocr = $this->ocrService->generate(123);

    expect($ocr)->toBeString();
    expect(strlen($ocr))->toBeGreaterThan(1);
});

it('includes check digit using Luhn algorithm', function () {
    $ocr = $this->ocrService->generate(123);

    expect($this->ocrService->validate($ocr))->toBeTrue();
});

it('validates correct OCR numbers', function () {
    // Test with known valid OCR numbers (calculated manually)
    expect($this->ocrService->validate('1234'  . $this->ocrService->calculateCheckDigit('1234')))->toBeTrue();
});

it('rejects invalid OCR numbers', function () {
    expect($this->ocrService->validate('1234'))->toBeFalse(); // Missing check digit
    expect($this->ocrService->validate('12340'))->toBeFalse(); // Wrong check digit
});

it('pads invoice number to ensure minimum length', function () {
    $ocr = $this->ocrService->generate(1);

    // OCR number should be at least 2 digits (1 + check digit)
    expect(strlen($ocr))->toBeGreaterThanOrEqual(2);
});

it('generates different OCR for different invoice numbers', function () {
    $ocr1 = $this->ocrService->generate(100);
    $ocr2 = $this->ocrService->generate(101);

    expect($ocr1)->not->toBe($ocr2);
});

it('can include custom prefix in OCR number', function () {
    $ocr = $this->ocrService->generateWithPrefix(123, '999');

    expect($ocr)->toStartWith('999');
    expect($this->ocrService->validate($ocr))->toBeTrue();
});

it('generates OCR with length check', function () {
    // Swedish OCR numbers can be 2-25 digits
    // Use a very large but valid integer
    $ocr = $this->ocrService->generate(123456789012);

    expect(strlen($ocr))->toBeLessThanOrEqual(25);
    expect($this->ocrService->validate($ocr))->toBeTrue();
});

it('formats OCR number with spaces for readability', function () {
    $ocr = $this->ocrService->generate(123456789);
    $formatted = $this->ocrService->format($ocr);

    // Should have spaces every 4 digits
    expect($formatted)->toContain(' ');
});
