<?php

use App\Services\VoucherTemplateService;

it('returns all template categories', function () {
    $service = new VoucherTemplateService();

    $categories = $service->getCategories();

    expect($categories)->toBeArray();
    expect($categories)->toContain('sales');
    expect($categories)->toContain('purchases');
    expect($categories)->toContain('taxes');
    expect($categories)->toContain('personnel');
    expect($categories)->toContain('bank');
    expect($categories)->toContain('other');
});

it('returns templates for a category', function () {
    $service = new VoucherTemplateService();

    $templates = $service->getTemplatesForCategory('sales');

    expect($templates)->toBeArray();
    expect($templates)->not->toBeEmpty();

    $firstTemplate = $templates[0];
    expect($firstTemplate)->toHaveKey('id');
    expect($firstTemplate)->toHaveKey('name');
    expect($firstTemplate)->toHaveKey('description');
    expect($firstTemplate)->toHaveKey('vat_rate');
});

it('returns a specific template by id', function () {
    $service = new VoucherTemplateService();

    $template = $service->getTemplate('sales_invoice_25');

    expect($template)->not->toBeNull();
    expect($template['name'])->toBe('Kundfaktura 25%');
    expect($template['vat_rate'])->toBe(25);
});

it('returns null for unknown template', function () {
    $service = new VoucherTemplateService();

    $template = $service->getTemplate('unknown_template');

    expect($template)->toBeNull();
});

it('calculates VAT from gross amount', function () {
    $service = new VoucherTemplateService();

    // 12 500 kr inkl 25% moms = 10 000 netto + 2 500 moms
    $result = $service->calculateVat(12500, 25, 'inclusive');

    expect($result['net'])->toBe(10000.0);
    expect($result['vat'])->toBe(2500.0);
    expect($result['gross'])->toBe(12500.0);
});

it('calculates VAT from net amount', function () {
    $service = new VoucherTemplateService();

    // 10 000 kr exkl moms + 25% = 12 500 brutto
    $result = $service->calculateVat(10000, 25, 'exclusive');

    expect($result['net'])->toBe(10000.0);
    expect($result['vat'])->toBe(2500.0);
    expect($result['gross'])->toBe(12500.0);
});

it('handles zero VAT rate', function () {
    $service = new VoucherTemplateService();

    $result = $service->calculateVat(10000, 0, 'inclusive');

    expect($result['net'])->toBe(10000.0);
    expect($result['vat'])->toBe(0.0);
    expect($result['gross'])->toBe(10000.0);
});

it('generates voucher rows for simple sales invoice', function () {
    $service = new VoucherTemplateService();

    $rows = $service->generateVoucherRows('sales_invoice_25', [
        'amount' => 12500,
        'bank_account' => '1930',
    ]);

    expect($rows)->toHaveCount(3);

    // Bank account debit
    expect($rows[0]['account_number'])->toBe('1930');
    expect($rows[0]['debit'])->toBe(12500.0);
    expect($rows[0]['credit'])->toBe(0.0);

    // VAT credit
    expect($rows[1]['account_number'])->toBe('2611');
    expect($rows[1]['debit'])->toBe(0.0);
    expect($rows[1]['credit'])->toBe(2500.0);

    // Revenue credit
    expect($rows[2]['account_number'])->toBe('3001');
    expect($rows[2]['debit'])->toBe(0.0);
    expect($rows[2]['credit'])->toBe(10000.0);
});

it('generates voucher rows for tax payment with multiple components', function () {
    $service = new VoucherTemplateService();

    $rows = $service->generateVoucherRows('tax_payment', [
        'amount' => 45000,
        'bank_account' => '1930',
        'employer_contributions' => 18500,
        'withheld_tax' => 14000,
        'vat_payment' => 12500,
    ]);

    expect($rows)->toHaveCount(4);

    // Employer contributions debit
    expect($rows[0]['account_number'])->toBe('2731');
    expect($rows[0]['debit'])->toBe(18500.0);

    // Withheld tax debit
    expect($rows[1]['account_number'])->toBe('2710');
    expect($rows[1]['debit'])->toBe(14000.0);

    // VAT debit
    expect($rows[2]['account_number'])->toBe('2650');
    expect($rows[2]['debit'])->toBe(12500.0);

    // Bank account credit
    expect($rows[3]['account_number'])->toBe('1930');
    expect($rows[3]['credit'])->toBe(45000.0);
});

it('generates voucher rows for back taxes (restskatt)', function () {
    $service = new VoucherTemplateService();

    $rows = $service->generateVoucherRows('back_taxes', [
        'amount' => 15000,
        'bank_account' => '1930',
        'tax_type' => 'vat', // moms
        'original_amount' => 12000,
        'interest' => 2500,
        'fees' => 500,
    ]);

    expect($rows)->toHaveCount(4);

    // Original tax debt debit
    expect($rows[0]['account_number'])->toBe('2650');
    expect($rows[0]['debit'])->toBe(12000.0);

    // Interest debit
    expect($rows[1]['account_number'])->toBe('8423');
    expect($rows[1]['debit'])->toBe(2500.0);

    // Fees debit
    expect($rows[2]['account_number'])->toBe('6992');
    expect($rows[2]['debit'])->toBe(500.0);

    // Bank credit
    expect($rows[3]['account_number'])->toBe('1930');
    expect($rows[3]['credit'])->toBe(15000.0);
});

it('generates voucher rows for EU purchase with reverse charge', function () {
    $service = new VoucherTemplateService();

    // EU purchase of 10 000 kr (net) - you only pay net to EU supplier
    // Reverse charge means you report both output and input VAT
    $rows = $service->generateVoucherRows('purchase_eu_reverse', [
        'amount' => -10000, // Negative because it's a payment
        'bank_account' => '1930',
    ]);

    expect($rows)->toHaveCount(4);

    // Expense debit (net amount)
    expect($rows[0]['account_number'])->toBe('4010');
    expect($rows[0]['debit'])->toBe(10000.0);
    expect($rows[0]['credit'])->toBe(0.0);

    // Input VAT debit (you can deduct this)
    expect($rows[1]['account_number'])->toBe('2645');
    expect($rows[1]['debit'])->toBe(2500.0);
    expect($rows[1]['credit'])->toBe(0.0);

    // Output VAT credit (you "owe" this - but it cancels with input)
    expect($rows[2]['account_number'])->toBe('2614');
    expect($rows[2]['debit'])->toBe(0.0);
    expect($rows[2]['credit'])->toBe(2500.0);

    // Bank credit (you pay net amount)
    expect($rows[3]['account_number'])->toBe('1930');
    expect($rows[3]['debit'])->toBe(0.0);
    expect($rows[3]['credit'])->toBe(10000.0);
});

it('generates voucher rows for import outside EU', function () {
    $service = new VoucherTemplateService();

    // Import from outside EU - 10 000 kr + 25% import VAT = 12 500 total
    // You pay customs/import VAT separately, so amount here is just goods
    $rows = $service->generateVoucherRows('purchase_non_eu', [
        'amount' => -10000,
        'bank_account' => '1930',
    ]);

    expect($rows)->toHaveCount(3);

    // Expense debit
    expect($rows[0]['account_number'])->toBe('4010');
    expect($rows[0]['debit'])->toBe(10000.0);

    // Import VAT debit (can be deducted)
    expect($rows[1]['account_number'])->toBe('2615');
    expect($rows[1]['debit'])->toBe(2500.0);

    // Bank credit (you pay goods + import VAT)
    expect($rows[2]['account_number'])->toBe('1930');
    expect($rows[2]['credit'])->toBe(12500.0);
});

it('generates voucher rows for salary payment', function () {
    $service = new VoucherTemplateService();

    // Net salary payment - reducing the liability
    $rows = $service->generateVoucherRows('salary_payment', [
        'amount' => -25000,
        'bank_account' => '1930',
    ]);

    expect($rows)->toHaveCount(2);

    // Reduce salary liability
    expect($rows[0]['account_number'])->toBe('2710');
    expect($rows[0]['debit'])->toBe(25000.0);

    // Bank credit
    expect($rows[1]['account_number'])->toBe('1930');
    expect($rows[1]['credit'])->toBe(25000.0);
});

it('generates voucher rows for VAT settlement with VAT to pay', function () {
    $service = new VoucherTemplateService();

    // VAT settlement: output VAT > input VAT = VAT to pay
    // Output: 10 000 + 2 000 = 12 000
    // Input: 8 000
    // To pay: 4 000
    $rows = $service->generateVoucherRows('vat_settlement', [
        'amount' => -4000, // Payment to Skatteverket
        'bank_account' => '1930',
        'output_vat_25' => 10000,
        'output_vat_12' => 2000,
        'output_vat_6' => 0,
        'input_vat' => 8000,
    ]);

    expect($rows)->toHaveCount(4);

    // Clear output VAT 25% (debit to reduce liability)
    expect($rows[0]['account_number'])->toBe('2611');
    expect($rows[0]['debit'])->toBe(10000.0);

    // Clear output VAT 12%
    expect($rows[1]['account_number'])->toBe('2621');
    expect($rows[1]['debit'])->toBe(2000.0);

    // Clear input VAT (credit to reduce asset)
    expect($rows[2]['account_number'])->toBe('2641');
    expect($rows[2]['credit'])->toBe(8000.0);

    // VAT to pay (credit = liability)
    expect($rows[3]['account_number'])->toBe('2650');
    expect($rows[3]['credit'])->toBe(4000.0);
});

it('generates voucher rows for VAT settlement with VAT to receive', function () {
    $service = new VoucherTemplateService();

    // VAT settlement: input VAT > output VAT = VAT to receive
    // Output: 5 000
    // Input: 8 000
    // To receive: 3 000
    $rows = $service->generateVoucherRows('vat_settlement', [
        'amount' => 3000, // Refund from Skatteverket
        'bank_account' => '1930',
        'output_vat_25' => 5000,
        'output_vat_12' => 0,
        'output_vat_6' => 0,
        'input_vat' => 8000,
    ]);

    expect($rows)->toHaveCount(3);

    // Clear output VAT 25%
    expect($rows[0]['account_number'])->toBe('2611');
    expect($rows[0]['debit'])->toBe(5000.0);

    // Clear input VAT
    expect($rows[1]['account_number'])->toBe('2641');
    expect($rows[1]['credit'])->toBe(8000.0);

    // VAT to receive (debit = receivable)
    expect($rows[2]['account_number'])->toBe('2650');
    expect($rows[2]['debit'])->toBe(3000.0);
});

it('suggests category based on transaction', function () {
    $service = new VoucherTemplateService();

    // Positive amount = sales
    expect($service->suggestCategory(['amount' => 12500, 'description' => 'Inbetalning']))
        ->toBe('sales');

    // Payment to Skatteverket = taxes
    expect($service->suggestCategory(['amount' => -45000, 'description' => 'SKATTEVERKET']))
        ->toBe('taxes');

    // Negative with store name = purchases
    expect($service->suggestCategory(['amount' => -4999, 'description' => 'IKEA']))
        ->toBe('purchases');

    // Bank fee = bank
    expect($service->suggestCategory(['amount' => -150, 'description' => 'Bankavgift']))
        ->toBe('bank');
});

it('returns category display names in Swedish', function () {
    $service = new VoucherTemplateService();

    $names = $service->getCategoryNames();

    expect($names['sales'])->toBe('Försäljning');
    expect($names['purchases'])->toBe('Inköp');
    expect($names['taxes'])->toBe('Skatter');
    expect($names['personnel'])->toBe('Personal');
    expect($names['bank'])->toBe('Bank & finans');
    expect($names['other'])->toBe('Övrigt');
});
