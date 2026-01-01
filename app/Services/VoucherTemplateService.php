<?php

namespace App\Services;

class VoucherTemplateService
{
    protected array $categories = [
        'sales',
        'purchases',
        'taxes',
        'personnel',
        'bank',
        'other',
    ];

    protected array $categoryNames = [
        'sales' => 'Försäljning',
        'purchases' => 'Inköp',
        'taxes' => 'Skatter',
        'personnel' => 'Personal',
        'bank' => 'Bank & finans',
        'other' => 'Övrigt',
    ];

    protected array $templates = [
        // Sales templates
        'sales_invoice_25' => [
            'id' => 'sales_invoice_25',
            'category' => 'sales',
            'name' => 'Kundfaktura 25%',
            'description' => 'Försäljning av varor/tjänster med 25% moms',
            'vat_rate' => 25,
            'accounts' => [
                'vat' => '2611',
                'revenue' => '3001',
            ],
        ],
        'sales_invoice_12' => [
            'id' => 'sales_invoice_12',
            'category' => 'sales',
            'name' => 'Kundfaktura 12%',
            'description' => 'Försäljning av livsmedel med 12% moms',
            'vat_rate' => 12,
            'accounts' => [
                'vat' => '2621',
                'revenue' => '3002',
            ],
        ],
        'sales_invoice_6' => [
            'id' => 'sales_invoice_6',
            'category' => 'sales',
            'name' => 'Kundfaktura 6%',
            'description' => 'Böcker, tidningar, kultur med 6% moms',
            'vat_rate' => 6,
            'accounts' => [
                'vat' => '2631',
                'revenue' => '3003',
            ],
        ],
        'sales_invoice_0' => [
            'id' => 'sales_invoice_0',
            'category' => 'sales',
            'name' => 'Kundfaktura momsfri',
            'description' => 'Momsfri försäljning inom Sverige',
            'vat_rate' => 0,
            'accounts' => [
                'revenue' => '3004',
            ],
        ],
        'sales_export' => [
            'id' => 'sales_export',
            'category' => 'sales',
            'name' => 'Export utanför EU',
            'description' => 'Försäljning till land utanför EU',
            'vat_rate' => 0,
            'accounts' => [
                'revenue' => '3105',
            ],
        ],

        // Purchase templates
        'purchase_goods_25' => [
            'id' => 'purchase_goods_25',
            'category' => 'purchases',
            'name' => 'Inköp varor 25%',
            'description' => 'Inköp av varor med 25% moms',
            'vat_rate' => 25,
            'accounts' => [
                'vat' => '2641',
                'expense' => '4010',
            ],
        ],
        'purchase_services_25' => [
            'id' => 'purchase_services_25',
            'category' => 'purchases',
            'name' => 'Inköp tjänster 25%',
            'description' => 'Inköp av tjänster med 25% moms',
            'vat_rate' => 25,
            'accounts' => [
                'vat' => '2641',
                'expense' => '6500',
            ],
        ],
        'purchase_eu_reverse' => [
            'id' => 'purchase_eu_reverse',
            'category' => 'purchases',
            'name' => 'EU-inköp (omvänd moms)',
            'description' => 'Inköp från EU-land med omvänd skattskyldighet',
            'vat_rate' => 25,
            'reverse_charge' => true,
            'accounts' => [
                'vat_in' => '2645',
                'vat_out' => '2614',
                'expense' => '4010',
            ],
        ],
        'purchase_non_eu' => [
            'id' => 'purchase_non_eu',
            'category' => 'purchases',
            'name' => 'Import utanför EU',
            'description' => 'Import från land utanför EU (tull + moms)',
            'vat_rate' => 25,
            'accounts' => [
                'vat' => '2615',
                'expense' => '4010',
            ],
        ],

        // Tax templates
        'tax_payment' => [
            'id' => 'tax_payment',
            'category' => 'taxes',
            'name' => 'Skatteinbetalning',
            'description' => 'Betalning av arbetsgivaravgifter, moms, F-skatt',
            'vat_rate' => null,
            'has_questions' => true,
            'questions' => [
                'employer_contributions' => 'Arbetsgivaravgifter',
                'withheld_tax' => 'Avdragen preliminärskatt',
                'vat_payment' => 'Moms att betala',
                'preliminary_tax' => 'F-skatt',
            ],
            'accounts' => [
                'employer_contributions' => '2731',
                'withheld_tax' => '2710',
                'vat_payment' => '2650',
                'preliminary_tax' => '2518',
            ],
        ],
        'vat_settlement' => [
            'id' => 'vat_settlement',
            'category' => 'taxes',
            'name' => 'Momsredovisning',
            'description' => 'Nollställ momskonton och bokför moms att betala/få tillbaka',
            'vat_rate' => null,
            'has_questions' => true,
            'questions' => [
                'output_vat_25' => 'Utgående moms 25%',
                'output_vat_12' => 'Utgående moms 12%',
                'output_vat_6' => 'Utgående moms 6%',
                'input_vat' => 'Ingående moms',
            ],
            'accounts' => [
                'output_vat_25' => '2611',
                'output_vat_12' => '2621',
                'output_vat_6' => '2631',
                'input_vat' => '2641',
                'settlement' => '2650',
            ],
        ],
        'back_taxes' => [
            'id' => 'back_taxes',
            'category' => 'taxes',
            'name' => 'Restskatt',
            'description' => 'Betalning av gammal skuld + ränta + avgifter',
            'vat_rate' => null,
            'has_questions' => true,
            'questions' => [
                'tax_type' => 'Vilken skattetyp?',
                'original_amount' => 'Ursprungligt belopp',
                'interest' => 'Ränta',
                'fees' => 'Avgifter',
            ],
            'tax_type_accounts' => [
                'vat' => '2650',
                'employer' => '2731',
                'preliminary' => '2510',
                'other' => '2510',
            ],
            'accounts' => [
                'interest' => '8423',
                'fees' => '6992',
            ],
        ],

        // Personnel templates
        'salary_payment' => [
            'id' => 'salary_payment',
            'category' => 'personnel',
            'name' => 'Löneutbetalning',
            'description' => 'Utbetalning av nettolön',
            'vat_rate' => null,
            'accounts' => [
                'liability' => '2710',
            ],
        ],

        // Bank templates
        'bank_fee' => [
            'id' => 'bank_fee',
            'category' => 'bank',
            'name' => 'Bankavgift',
            'description' => 'Kontoavgift, kortavgift etc',
            'vat_rate' => 0,
            'accounts' => [
                'expense' => '6570',
            ],
        ],
        'bank_interest_expense' => [
            'id' => 'bank_interest_expense',
            'category' => 'bank',
            'name' => 'Räntekostnad',
            'description' => 'Ränta på lån eller kredit',
            'vat_rate' => 0,
            'accounts' => [
                'expense' => '8400',
            ],
        ],
        'bank_interest_income' => [
            'id' => 'bank_interest_income',
            'category' => 'bank',
            'name' => 'Ränteintäkt',
            'description' => 'Ränta på bankkonto',
            'vat_rate' => 0,
            'accounts' => [
                'revenue' => '8310',
            ],
        ],

        // Other templates
        'representation' => [
            'id' => 'representation',
            'category' => 'other',
            'name' => 'Representation',
            'description' => 'Representation (ej avdragsgill moms)',
            'vat_rate' => 0,
            'accounts' => [
                'expense' => '6072',
            ],
        ],
    ];

    public function getCategories(): array
    {
        return $this->categories;
    }

    public function getCategoryNames(): array
    {
        return $this->categoryNames;
    }

    public function getTemplatesForCategory(string $category): array
    {
        return array_values(array_filter(
            $this->templates,
            fn($t) => $t['category'] === $category
        ));
    }

    public function getTemplate(string $id): ?array
    {
        return $this->templates[$id] ?? null;
    }

    public function calculateVat(float $amount, float $vatRate, string $type = 'inclusive'): array
    {
        if ($vatRate === 0 || $vatRate === 0.0) {
            return [
                'net' => $amount,
                'vat' => 0.0,
                'gross' => $amount,
            ];
        }

        if ($type === 'inclusive') {
            $net = $amount / (1 + $vatRate / 100);
            $vat = $amount - $net;

            return [
                'net' => round($net, 2),
                'vat' => round($vat, 2),
                'gross' => $amount,
            ];
        }

        // exclusive
        $vat = $amount * ($vatRate / 100);
        $gross = $amount + $vat;

        return [
            'net' => $amount,
            'vat' => round($vat, 2),
            'gross' => round($gross, 2),
        ];
    }

    public function generateVoucherRows(string $templateId, array $data): array
    {
        $template = $this->getTemplate($templateId);

        if (!$template) {
            return [];
        }

        $rows = [];
        $bankAccount = $data['bank_account'] ?? '1930';
        $amount = (float) abs($data['amount']);

        // Handle different template types
        switch ($templateId) {
            case 'sales_invoice_25':
            case 'sales_invoice_12':
            case 'sales_invoice_6':
                $vatCalc = $this->calculateVat($amount, $template['vat_rate'], 'inclusive');

                // Bank debit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => $amount,
                    'credit' => 0.0,
                ];

                // VAT credit
                $rows[] = [
                    'account_number' => $template['accounts']['vat'],
                    'debit' => 0.0,
                    'credit' => $vatCalc['vat'],
                ];

                // Revenue credit
                $rows[] = [
                    'account_number' => $template['accounts']['revenue'],
                    'debit' => 0.0,
                    'credit' => $vatCalc['net'],
                ];
                break;

            case 'sales_invoice_0':
            case 'sales_export':
                // Bank debit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => $amount,
                    'credit' => 0.0,
                ];

                // Revenue credit
                $rows[] = [
                    'account_number' => $template['accounts']['revenue'],
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;

            case 'tax_payment':
                $components = [];

                if (!empty($data['employer_contributions'])) {
                    $components[] = [
                        'account' => '2731',
                        'amount' => (float) $data['employer_contributions'],
                    ];
                }
                if (!empty($data['withheld_tax'])) {
                    $components[] = [
                        'account' => '2710',
                        'amount' => (float) $data['withheld_tax'],
                    ];
                }
                if (!empty($data['vat_payment'])) {
                    $components[] = [
                        'account' => '2650',
                        'amount' => (float) $data['vat_payment'],
                    ];
                }
                if (!empty($data['preliminary_tax'])) {
                    $components[] = [
                        'account' => '2518',
                        'amount' => (float) $data['preliminary_tax'],
                    ];
                }

                foreach ($components as $component) {
                    $rows[] = [
                        'account_number' => $component['account'],
                        'debit' => $component['amount'],
                        'credit' => 0.0,
                    ];
                }

                // Bank credit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;

            case 'back_taxes':
                $taxTypeAccount = $template['tax_type_accounts'][$data['tax_type'] ?? 'other'] ?? '2510';

                // Original amount
                if (!empty($data['original_amount'])) {
                    $rows[] = [
                        'account_number' => $taxTypeAccount,
                        'debit' => (float) $data['original_amount'],
                        'credit' => 0.0,
                    ];
                }

                // Interest
                if (!empty($data['interest'])) {
                    $rows[] = [
                        'account_number' => $template['accounts']['interest'],
                        'debit' => (float) $data['interest'],
                        'credit' => 0.0,
                    ];
                }

                // Fees
                if (!empty($data['fees'])) {
                    $rows[] = [
                        'account_number' => $template['accounts']['fees'],
                        'debit' => (float) $data['fees'],
                        'credit' => 0.0,
                    ];
                }

                // Bank credit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;

            case 'vat_settlement':
                // VAT settlement - clear VAT accounts and book difference
                $outputVat25 = (float) ($data['output_vat_25'] ?? 0);
                $outputVat12 = (float) ($data['output_vat_12'] ?? 0);
                $outputVat6 = (float) ($data['output_vat_6'] ?? 0);
                $inputVat = (float) ($data['input_vat'] ?? 0);

                $totalOutput = $outputVat25 + $outputVat12 + $outputVat6;
                $vatDifference = $totalOutput - $inputVat;

                // Clear output VAT 25% (debit to reduce liability)
                if ($outputVat25 > 0) {
                    $rows[] = [
                        'account_number' => $template['accounts']['output_vat_25'],
                        'debit' => $outputVat25,
                        'credit' => 0.0,
                    ];
                }

                // Clear output VAT 12%
                if ($outputVat12 > 0) {
                    $rows[] = [
                        'account_number' => $template['accounts']['output_vat_12'],
                        'debit' => $outputVat12,
                        'credit' => 0.0,
                    ];
                }

                // Clear output VAT 6%
                if ($outputVat6 > 0) {
                    $rows[] = [
                        'account_number' => $template['accounts']['output_vat_6'],
                        'debit' => $outputVat6,
                        'credit' => 0.0,
                    ];
                }

                // Clear input VAT (credit to reduce asset)
                if ($inputVat > 0) {
                    $rows[] = [
                        'account_number' => $template['accounts']['input_vat'],
                        'debit' => 0.0,
                        'credit' => $inputVat,
                    ];
                }

                // Settlement account - VAT to pay (credit) or receive (debit)
                if ($vatDifference > 0) {
                    // VAT to pay - credit (liability)
                    $rows[] = [
                        'account_number' => $template['accounts']['settlement'],
                        'debit' => 0.0,
                        'credit' => $vatDifference,
                    ];
                } else if ($vatDifference < 0) {
                    // VAT to receive - debit (receivable)
                    $rows[] = [
                        'account_number' => $template['accounts']['settlement'],
                        'debit' => abs($vatDifference),
                        'credit' => 0.0,
                    ];
                }
                break;

            case 'purchase_goods_25':
            case 'purchase_services_25':
                $vatCalc = $this->calculateVat($amount, $template['vat_rate'], 'inclusive');

                // Expense debit
                $rows[] = [
                    'account_number' => $template['accounts']['expense'],
                    'debit' => $vatCalc['net'],
                    'credit' => 0.0,
                ];

                // VAT debit (ingående moms)
                $rows[] = [
                    'account_number' => $template['accounts']['vat'],
                    'debit' => $vatCalc['vat'],
                    'credit' => 0.0,
                ];

                // Bank credit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;

            case 'purchase_eu_reverse':
                // EU purchase with reverse charge - you pay NET to supplier
                // but report both output and input VAT (they cancel out)
                $vatAmount = $amount * ($template['vat_rate'] / 100);

                // Expense debit (net amount = what you paid)
                $rows[] = [
                    'account_number' => $template['accounts']['expense'],
                    'debit' => $amount,
                    'credit' => 0.0,
                ];

                // Input VAT debit (ingående moms förvärv EU - you can deduct)
                $rows[] = [
                    'account_number' => $template['accounts']['vat_in'],
                    'debit' => $vatAmount,
                    'credit' => 0.0,
                ];

                // Output VAT credit (utgående moms förvärv EU - you "owe")
                $rows[] = [
                    'account_number' => $template['accounts']['vat_out'],
                    'debit' => 0.0,
                    'credit' => $vatAmount,
                ];

                // Bank credit (you pay net amount)
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;

            case 'purchase_non_eu':
                // Import from outside EU - you pay import VAT to customs
                $vatAmount = $amount * ($template['vat_rate'] / 100);

                // Expense debit (goods value)
                $rows[] = [
                    'account_number' => $template['accounts']['expense'],
                    'debit' => $amount,
                    'credit' => 0.0,
                ];

                // Import VAT debit (can be deducted)
                $rows[] = [
                    'account_number' => $template['accounts']['vat'],
                    'debit' => $vatAmount,
                    'credit' => 0.0,
                ];

                // Bank credit (goods + import VAT)
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => 0.0,
                    'credit' => $amount + $vatAmount,
                ];
                break;

            case 'salary_payment':
                // Net salary payment - reduces liability to employee
                $rows[] = [
                    'account_number' => $template['accounts']['liability'],
                    'debit' => $amount,
                    'credit' => 0.0,
                ];

                // Bank credit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;

            case 'bank_fee':
            case 'bank_interest_expense':
            case 'representation':
                // Expense debit
                $rows[] = [
                    'account_number' => $template['accounts']['expense'],
                    'debit' => $amount,
                    'credit' => 0.0,
                ];

                // Bank credit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;

            case 'bank_interest_income':
                // Bank debit
                $rows[] = [
                    'account_number' => $bankAccount,
                    'debit' => $amount,
                    'credit' => 0.0,
                ];

                // Revenue credit
                $rows[] = [
                    'account_number' => $template['accounts']['revenue'],
                    'debit' => 0.0,
                    'credit' => $amount,
                ];
                break;
        }

        return $rows;
    }

    public function suggestCategory(array $transaction): string
    {
        $amount = $transaction['amount'] ?? 0;
        $description = strtolower($transaction['description'] ?? '');

        // Positive amount = likely sales
        if ($amount > 0) {
            return 'sales';
        }

        // Check for tax-related keywords
        if (str_contains($description, 'skatteverket') ||
            str_contains($description, 'skattekonto') ||
            str_contains($description, 'kronofogden')) {
            return 'taxes';
        }

        // Check for bank-related
        if (str_contains($description, 'bankavgift') ||
            str_contains($description, 'kortavgift') ||
            str_contains($description, 'ränta')) {
            return 'bank';
        }

        // Check for salary
        if (str_contains($description, 'lön') ||
            str_contains($description, 'salary')) {
            return 'personnel';
        }

        // Default for negative amounts = purchases
        return 'purchases';
    }
}
