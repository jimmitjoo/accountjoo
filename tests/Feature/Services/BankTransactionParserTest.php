<?php

use App\Services\BankTransactionParser;

beforeEach(function () {
    $this->parser = new BankTransactionParser();
    $this->fixturesPath = base_path('tests/Fixtures/BankImport');
});

it('detects Swedbank format', function () {
    $content = file_get_contents($this->fixturesPath . '/swedbank.csv');

    $format = $this->parser->detectFormat($content);

    expect($format)->toBe('swedbank');
});

it('detects SEB semicolon format', function () {
    $content = file_get_contents($this->fixturesPath . '/seb_semicolon.csv');

    $format = $this->parser->detectFormat($content);

    expect($format)->toBe('seb');
});

it('detects SEB comma format', function () {
    $content = file_get_contents($this->fixturesPath . '/seb_comma.csv');

    $format = $this->parser->detectFormat($content);

    expect($format)->toBe('seb');
});

it('detects SEB tab format', function () {
    $content = file_get_contents($this->fixturesPath . '/seb_tab.csv');

    $format = $this->parser->detectFormat($content);

    expect($format)->toBe('seb');
});

it('parses Swedbank transactions', function () {
    $content = file_get_contents($this->fixturesPath . '/swedbank.csv');

    $transactions = $this->parser->parse($content);

    expect($transactions)->toHaveCount(5);
    expect($transactions[0]['date'])->toBe('2024-01-30');
    expect($transactions[0]['description'])->toBe('LEVERANTÖR AB');
    expect($transactions[0]['amount'])->toBe(-5000.00);
});

it('parses SEB semicolon transactions', function () {
    $content = file_get_contents($this->fixturesPath . '/seb_semicolon.csv');

    $transactions = $this->parser->parse($content);

    expect($transactions)->toHaveCount(5);
    expect($transactions[0]['date'])->toBe('2024-01-30');
    expect($transactions[0]['description'])->toBe('BG 5888-9098');
    expect($transactions[0]['amount'])->toBe(15309.00);
});

it('parses SEB comma transactions', function () {
    $content = file_get_contents($this->fixturesPath . '/seb_comma.csv');

    $transactions = $this->parser->parse($content);

    expect($transactions)->toHaveCount(4);
    expect($transactions[0]['amount'])->toBe(15309.00);
});

it('parses SEB tab transactions', function () {
    $content = file_get_contents($this->fixturesPath . '/seb_tab.csv');

    $transactions = $this->parser->parse($content);

    expect($transactions)->toHaveCount(3);
    expect($transactions[0]['amount'])->toBe(15309.00);
});

it('normalizes transaction data structure', function () {
    $content = file_get_contents($this->fixturesPath . '/swedbank.csv');

    $transactions = $this->parser->parse($content);

    expect($transactions[0])->toHaveKeys(['date', 'description', 'amount', 'balance', 'reference', 'type']);
});

it('handles Swedish decimal format with comma', function () {
    $content = file_get_contents($this->fixturesPath . '/seb_semicolon.csv');

    $transactions = $this->parser->parse($content);

    // -27616,88 should become -27616.88
    expect($transactions[1]['amount'])->toBe(-27616.88);
});

it('identifies incoming payments', function () {
    $content = file_get_contents($this->fixturesPath . '/swedbank.csv');

    $transactions = $this->parser->parse($content);

    $incoming = array_filter($transactions, fn($t) => $t['amount'] > 0);
    expect(count($incoming))->toBe(2); // Bankgiro + Swish
});

it('identifies outgoing payments', function () {
    $content = file_get_contents($this->fixturesPath . '/swedbank.csv');

    $transactions = $this->parser->parse($content);

    $outgoing = array_filter($transactions, fn($t) => $t['amount'] < 0);
    expect(count($outgoing))->toBe(3);
});

it('extracts bankgiro reference', function () {
    $content = file_get_contents($this->fixturesPath . '/swedbank.csv');

    $transactions = $this->parser->parse($content);

    // Transaction with "BG 123-4567"
    expect($transactions[1]['reference'])->toBe('BG 123-4567');
});

it('returns empty array for invalid content', function () {
    $transactions = $this->parser->parse('invalid content');

    expect($transactions)->toBeArray();
    expect($transactions)->toBeEmpty();
});
