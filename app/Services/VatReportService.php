<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class VatReportService
{
    protected Organization $organization;

    // Swedish VAT account numbers
    protected const VAT_ACCOUNTS = [
        'output_25' => '2610', // Utgående moms 25%
        'output_12' => '2620', // Utgående moms 12%
        'output_6' => '2630',  // Utgående moms 6%
        'input' => '2640',     // Ingående moms
    ];

    protected const VAT_RATES = [
        25 => 0.25,
        12 => 0.12,
        6 => 0.06,
    ];

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
    }

    /**
     * Calculate VAT for a given period.
     */
    public function calculate(string $startDate, string $endDate): array
    {
        $outputVat25 = $this->getVatAmount(self::VAT_ACCOUNTS['output_25'], $startDate, $endDate);
        $outputVat12 = $this->getVatAmount(self::VAT_ACCOUNTS['output_12'], $startDate, $endDate);
        $outputVat6 = $this->getVatAmount(self::VAT_ACCOUNTS['output_6'], $startDate, $endDate);
        $inputVat = $this->getInputVatAmount(self::VAT_ACCOUNTS['input'], $startDate, $endDate);

        $totalOutputVat = $outputVat25 + $outputVat12 + $outputVat6;
        $vatToPay = $totalOutputVat - $inputVat;

        return [
            'period_start' => $startDate,
            'period_end' => $endDate,
            'output_vat_25' => $outputVat25,
            'output_vat_12' => $outputVat12,
            'output_vat_6' => $outputVat6,
            'total_output_vat' => $totalOutputVat,
            'input_vat' => $inputVat,
            'vat_to_pay' => $vatToPay,
            'sales_base_25' => $this->calculateSalesBase($outputVat25, 25),
            'sales_base_12' => $this->calculateSalesBase($outputVat12, 12),
            'sales_base_6' => $this->calculateSalesBase($outputVat6, 6),
        ];
    }

    /**
     * Generate SKV 4700 form data.
     */
    public function generateSkv4700(string $startDate, string $endDate): array
    {
        $report = $this->calculate($startDate, $endDate);

        return [
            'organization_name' => $this->organization->name,
            'organization_number' => $this->organization->org_number,
            'period_start' => $startDate,
            'period_end' => $endDate,
            // Ruta 05-07: Beskattningsunderlag (sales base amounts)
            'ruta_05' => $report['sales_base_25'], // Försäljning 25%
            'ruta_06' => $report['sales_base_12'], // Försäljning 12%
            'ruta_07' => $report['sales_base_6'],  // Försäljning 6%
            // Ruta 10-12: Utgående moms
            'ruta_10' => $report['output_vat_25'],
            'ruta_11' => $report['output_vat_12'],
            'ruta_12' => $report['output_vat_6'],
            // Ruta 48: Ingående moms
            'ruta_48' => $report['input_vat'],
            // Ruta 49: Moms att betala eller få tillbaka
            'ruta_49' => $report['vat_to_pay'],
        ];
    }

    /**
     * Get available periods for VAT reporting.
     */
    public function getAvailablePeriods(int $year, string $type = 'monthly'): array
    {
        $periods = [];

        if ($type === 'monthly') {
            $months = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Mars',
                4 => 'April',
                5 => 'Maj',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Augusti',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'December',
            ];

            foreach ($months as $month => $name) {
                $start = Carbon::create($year, $month, 1);
                $end = $start->copy()->endOfMonth();

                $periods[] = [
                    'label' => "{$name} {$year}",
                    'start' => $start->format('Y-m-d'),
                    'end' => $end->format('Y-m-d'),
                ];
            }
        } elseif ($type === 'quarterly') {
            for ($q = 1; $q <= 4; $q++) {
                $startMonth = ($q - 1) * 3 + 1;
                $start = Carbon::create($year, $startMonth, 1);
                $end = $start->copy()->addMonths(2)->endOfMonth();

                $periods[] = [
                    'label' => "Kvartal {$q} {$year}",
                    'start' => $start->format('Y-m-d'),
                    'end' => $end->format('Y-m-d'),
                ];
            }
        } elseif ($type === 'yearly') {
            $periods[] = [
                'label' => "Helår {$year}",
                'start' => "{$year}-01-01",
                'end' => "{$year}-12-31",
            ];
        }

        return $periods;
    }

    /**
     * Get VAT amount from credit transactions on VAT account.
     * Output VAT is credited (negative for the company = liability).
     */
    protected function getVatAmount(string $accountNumber, string $startDate, string $endDate): float
    {
        $result = Transaction::query()
            ->join('vouchers', 'transactions.voucher_id', '=', 'vouchers.id')
            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
            ->where('vouchers.organization_id', $this->organization->id)
            ->where('accounts.number', $accountNumber)
            ->whereBetween('vouchers.date', [$startDate, $endDate])
            ->select(DB::raw('SUM(credit) - SUM(debit) as vat_amount'))
            ->first();

        return (float) ($result->vat_amount ?? 0);
    }

    /**
     * Get input VAT amount from debit transactions on input VAT account.
     * Input VAT is debited (asset for the company).
     */
    protected function getInputVatAmount(string $accountNumber, string $startDate, string $endDate): float
    {
        $result = Transaction::query()
            ->join('vouchers', 'transactions.voucher_id', '=', 'vouchers.id')
            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
            ->where('vouchers.organization_id', $this->organization->id)
            ->where('accounts.number', $accountNumber)
            ->whereBetween('vouchers.date', [$startDate, $endDate])
            ->select(DB::raw('SUM(debit) - SUM(credit) as vat_amount'))
            ->first();

        return (float) ($result->vat_amount ?? 0);
    }

    /**
     * Calculate sales base (beskattningsunderlag) from VAT amount.
     */
    protected function calculateSalesBase(float $vatAmount, int $vatRate): float
    {
        if ($vatAmount == 0) {
            return 0.0;
        }

        $rate = self::VAT_RATES[$vatRate] ?? 0.25;

        return round($vatAmount / $rate, 2);
    }
}
