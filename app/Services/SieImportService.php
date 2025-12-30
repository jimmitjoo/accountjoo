<?php

namespace App\Services;

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Voucher;
use Carbon\Carbon;
use InvalidArgumentException;

class SieImportService
{
    protected Organization $organization;

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
    }

    /**
     * Parse SIE content and return structured data.
     */
    public function parse(string $content): array
    {
        $lines = explode("\n", $content);

        $result = [
            'header' => [
                'program' => null,
                'sieType' => null,
                'companyName' => null,
                'orgNumber' => null,
            ],
            'fiscalYear' => [
                'startDate' => null,
                'endDate' => null,
            ],
            'accounts' => [],
            'vouchers' => [],
        ];

        $inVoucher = false;
        $currentVoucher = null;

        foreach ($lines as $line) {
            $line = trim($line);

            if (empty($line)) {
                continue;
            }

            // Handle voucher block
            if ($line === '{') {
                $inVoucher = true;
                continue;
            }

            if ($line === '}') {
                if ($currentVoucher !== null) {
                    $result['vouchers'][] = $currentVoucher;
                    $currentVoucher = null;
                }
                $inVoucher = false;
                continue;
            }

            if ($inVoucher && $currentVoucher !== null) {
                // Parse transaction inside voucher
                if (str_starts_with($line, '#TRANS')) {
                    $transaction = $this->parseTransaction($line);
                    if ($transaction) {
                        $currentVoucher['transactions'][] = $transaction;
                    }
                }
                continue;
            }

            // Parse header and data lines
            if (str_starts_with($line, '#PROGRAM')) {
                $result['header']['program'] = $this->extractQuotedString($line);
            } elseif (str_starts_with($line, '#SIETYP')) {
                $result['header']['sieType'] = (int) $this->extractValue($line);
            } elseif (str_starts_with($line, '#FNAMN')) {
                $result['header']['companyName'] = $this->extractQuotedString($line);
            } elseif (str_starts_with($line, '#ORGNR')) {
                $result['header']['orgNumber'] = $this->extractValue($line);
            } elseif (str_starts_with($line, '#RAR')) {
                $rarData = $this->parseRar($line);
                $result['fiscalYear'] = $rarData;
            } elseif (str_starts_with($line, '#KONTO')) {
                $account = $this->parseAccount($line);
                if ($account) {
                    $result['accounts'][$account['number']] = $account['name'];
                }
            } elseif (str_starts_with($line, '#VER')) {
                $currentVoucher = $this->parseVoucher($line);
            }
        }

        return $result;
    }

    /**
     * Import SIE content into the organization.
     */
    public function import(string $content): array
    {
        // Validate SIE format
        if (!$this->isValidSieFormat($content)) {
            throw new InvalidArgumentException('Invalid SIE format');
        }

        $parsed = $this->parse($content);

        $stats = [
            'accounts_imported' => 0,
            'vouchers_imported' => 0,
            'transactions_imported' => 0,
        ];

        // Import fiscal year
        $fiscalYear = $this->importFiscalYear($parsed['fiscalYear']);

        // Import accounts
        foreach ($parsed['accounts'] as $number => $name) {
            $this->importAccount($number, $name);
            $stats['accounts_imported']++;
        }

        // Import vouchers
        if ($fiscalYear) {
            foreach ($parsed['vouchers'] as $voucherData) {
                $voucher = $this->importVoucher($voucherData, $fiscalYear);
                if ($voucher) {
                    $stats['vouchers_imported']++;
                    $stats['transactions_imported'] += count($voucherData['transactions'] ?? []);
                }
            }
        }

        return $stats;
    }

    /**
     * Validate SIE format.
     */
    protected function isValidSieFormat(string $content): bool
    {
        // Must contain #FLAGGA or #SIETYP
        return str_contains($content, '#FLAGGA') || str_contains($content, '#SIETYP');
    }

    /**
     * Parse RAR (fiscal year) line.
     */
    protected function parseRar(string $line): array
    {
        // Format: #RAR 0 20240101 20241231
        if (preg_match('/#RAR\s+\d+\s+(\d{8})\s+(\d{8})/', $line, $matches)) {
            return [
                'startDate' => $this->parseDate($matches[1]),
                'endDate' => $this->parseDate($matches[2]),
            ];
        }

        return ['startDate' => null, 'endDate' => null];
    }

    /**
     * Parse account line.
     */
    protected function parseAccount(string $line): ?array
    {
        // Format: #KONTO 1510 "Kundfordringar"
        if (preg_match('/#KONTO\s+(\d+)\s+"([^"]*(?:\\"[^"]*)*)"/', $line, $matches)) {
            return [
                'number' => $matches[1],
                'name' => $this->unescapeString($matches[2]),
            ];
        }

        return null;
    }

    /**
     * Parse voucher line.
     */
    protected function parseVoucher(string $line): ?array
    {
        // Format: #VER "" 1 20240115 "Description"
        if (preg_match('/#VER\s+"[^"]*"\s+(\d+)\s+(\d{8})\s+"([^"]*(?:\\"[^"]*)*)"/', $line, $matches)) {
            return [
                'number' => (int) $matches[1],
                'date' => $this->parseDate($matches[2]),
                'description' => $this->unescapeString($matches[3]),
                'transactions' => [],
            ];
        }

        return null;
    }

    /**
     * Parse transaction line.
     */
    protected function parseTransaction(string $line): ?array
    {
        // Format: #TRANS 1510 {} 12500.00
        if (preg_match('/#TRANS\s+(\d+)\s+\{\}\s+([-\d.]+)/', $line, $matches)) {
            return [
                'account' => $matches[1],
                'amount' => (float) $matches[2],
            ];
        }

        return null;
    }

    /**
     * Import fiscal year.
     */
    protected function importFiscalYear(array $fiscalYearData): ?FiscalYear
    {
        if (empty($fiscalYearData['startDate']) || empty($fiscalYearData['endDate'])) {
            return null;
        }

        $startDate = Carbon::parse($fiscalYearData['startDate']);
        $endDate = Carbon::parse($fiscalYearData['endDate']);

        // Check if fiscal year exists
        $existing = FiscalYear::where('organization_id', $this->organization->id)
            ->where('start_date', $startDate)
            ->where('end_date', $endDate)
            ->first();

        if ($existing) {
            return $existing;
        }

        return FiscalYear::create([
            'organization_id' => $this->organization->id,
            'name' => 'Räkenskapsår ' . $startDate->year,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    /**
     * Import account.
     */
    protected function importAccount(string $number, string $name): Account
    {
        $type = $this->determineAccountType($number);

        return Account::updateOrCreate(
            [
                'organization_id' => $this->organization->id,
                'number' => $number,
            ],
            [
                'name' => $name,
                'type' => $type,
            ]
        );
    }

    /**
     * Import voucher with transactions.
     */
    protected function importVoucher(array $voucherData, FiscalYear $fiscalYear): ?Voucher
    {
        $voucher = Voucher::create([
            'organization_id' => $this->organization->id,
            'fiscal_year_id' => $fiscalYear->id,
            'voucher_number' => $voucherData['number'],
            'date' => $voucherData['date'],
            'description' => $voucherData['description'],
        ]);

        foreach ($voucherData['transactions'] as $transactionData) {
            $account = Account::where('organization_id', $this->organization->id)
                ->where('number', $transactionData['account'])
                ->first();

            if ($account) {
                $amount = $transactionData['amount'];

                $voucher->transactions()->create([
                    'account_id' => $account->id,
                    'debit' => $amount > 0 ? $amount : 0,
                    'credit' => $amount < 0 ? abs($amount) : 0,
                ]);
            }
        }

        return $voucher;
    }

    /**
     * Determine account type from account number.
     */
    protected function determineAccountType(string $number): string
    {
        $firstDigit = (int) substr($number, 0, 1);

        return match (true) {
            $firstDigit === 1 => 'asset',
            $firstDigit === 2 && (int) $number < 2900 => 'liability',
            $firstDigit === 2 => 'equity',
            $firstDigit === 3 => 'revenue',
            $firstDigit >= 4 && $firstDigit <= 8 => 'expense',
            default => 'asset',
        };
    }

    /**
     * Parse date from YYYYMMDD format.
     */
    protected function parseDate(string $date): string
    {
        return substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2);
    }

    /**
     * Extract value after tag.
     */
    protected function extractValue(string $line): string
    {
        $parts = preg_split('/\s+/', $line, 2);
        return $parts[1] ?? '';
    }

    /**
     * Extract first quoted string from line.
     */
    protected function extractQuotedString(string $line): ?string
    {
        // Match first quoted string, handling escaped quotes
        if (preg_match('/"((?:[^"\\\\]|\\\\.)*)"/', $line, $matches)) {
            return $this->unescapeString($matches[1]);
        }

        return null;
    }

    /**
     * Unescape SIE string.
     */
    protected function unescapeString(string $str): string
    {
        return str_replace('\\"', '"', $str);
    }
}
