<?php

namespace App\Services;

use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class AnnualReportService
{
    protected Organization $organization;
    protected FiscalYear $fiscalYear;

    public function __construct(Organization $organization, FiscalYear $fiscalYear)
    {
        $this->organization = $organization;
        $this->fiscalYear = $fiscalYear;
    }

    /**
     * Get income statement data (resultaträkning).
     */
    public function getIncomeStatement(): array
    {
        $accountTotals = $this->getAccountTotals();

        $netSales = $this->sumByAccountRange($accountTotals, '3000', '3999', 'credit');
        $otherRevenue = $this->sumByAccountRange($accountTotals, '3700', '3799', 'credit');
        $totalRevenue = $netSales + $otherRevenue;

        // Operating expenses (4xxx-6xxx)
        $costOfGoods = $this->sumByAccountRange($accountTotals, '4000', '4999', 'debit');
        $otherOperatingExpenses = $this->sumByAccountRange($accountTotals, '5000', '6999', 'debit');

        // Personnel costs (7xxx)
        $personnelCosts = $this->sumByAccountRange($accountTotals, '7000', '7999', 'debit');

        // Other operating costs (depreciation, etc. 78xx)
        $depreciation = $this->sumByAccountRange($accountTotals, '7800', '7899', 'debit');

        $operatingExpenses = $costOfGoods + $otherOperatingExpenses + $personnelCosts;
        $operatingResult = $totalRevenue - $operatingExpenses;

        // Financial items (8xxx)
        $financialIncome = $this->sumByAccountRange($accountTotals, '8300', '8399', 'credit');
        $financialExpenses = $this->sumByAccountRange($accountTotals, '8400', '8499', 'debit');
        $financialNet = $financialIncome - $financialExpenses;

        $resultBeforeTax = $operatingResult + $financialNet;

        // Tax (89xx)
        $tax = $this->sumByAccountRange($accountTotals, '8900', '8999', 'debit');

        $yearResult = $resultBeforeTax - $tax;

        return [
            'net_sales' => $netSales,
            'other_revenue' => $otherRevenue,
            'total_revenue' => $totalRevenue,
            'cost_of_goods' => $costOfGoods,
            'other_operating_expenses' => $otherOperatingExpenses,
            'personnel_costs' => $personnelCosts,
            'depreciation' => $depreciation,
            'operating_expenses' => $operatingExpenses,
            'operating_result' => $operatingResult,
            'financial_income' => $financialIncome,
            'financial_expenses' => $financialExpenses,
            'financial_net' => $financialNet,
            'result_before_tax' => $resultBeforeTax,
            'tax' => $tax,
            'year_result' => $yearResult,
        ];
    }

    /**
     * Get balance sheet data (balansräkning).
     */
    public function getBalanceSheet(): array
    {
        $accountTotals = $this->getAccountTotalsForBalanceSheet();

        // Assets (Tillgångar)
        // Fixed assets (Anläggningstillgångar)
        $intangibleAssets = $this->sumByAccountRange($accountTotals, '1000', '1099', 'debit');
        $tangibleAssets = $this->sumByAccountRange($accountTotals, '1100', '1299', 'debit');
        $financialAssets = $this->sumByAccountRange($accountTotals, '1300', '1399', 'debit');
        $totalFixedAssets = $intangibleAssets + $tangibleAssets + $financialAssets;

        // Current assets (Omsättningstillgångar)
        $inventory = $this->sumByAccountRange($accountTotals, '1400', '1499', 'debit');
        $receivables = $this->sumByAccountRange($accountTotals, '1500', '1799', 'debit');
        $cashAndBank = $this->sumByAccountRange($accountTotals, '1900', '1999', 'debit');
        $totalCurrentAssets = $inventory + $receivables + $cashAndBank;

        $totalAssets = $totalFixedAssets + $totalCurrentAssets;

        // Equity (Eget kapital)
        $shareCapital = $this->sumByAccountRange($accountTotals, '2080', '2089', 'credit');
        $retainedEarnings = $this->sumByAccountRange($accountTotals, '2090', '2098', 'credit');
        $totalEquity = $shareCapital + $retainedEarnings;

        // Liabilities (Skulder)
        // Long-term liabilities
        $longTermLiabilities = $this->sumByAccountRange($accountTotals, '2300', '2399', 'credit');

        // Current liabilities
        $accountsPayable = $this->sumByAccountRange($accountTotals, '2400', '2499', 'credit');
        $taxLiabilities = $this->sumByAccountRange($accountTotals, '2500', '2599', 'credit');
        $vatLiabilities = $this->sumByAccountRange($accountTotals, '2600', '2699', 'credit');
        $otherCurrentLiabilities = $this->sumByAccountRange($accountTotals, '2700', '2999', 'credit');
        $totalCurrentLiabilities = $accountsPayable + $taxLiabilities + $vatLiabilities + $otherCurrentLiabilities;

        $totalLiabilities = $longTermLiabilities + $totalCurrentLiabilities;

        return [
            'intangible_assets' => $intangibleAssets,
            'tangible_assets' => $tangibleAssets,
            'financial_assets' => $financialAssets,
            'total_fixed_assets' => $totalFixedAssets,
            'inventory' => $inventory,
            'receivables' => $receivables,
            'cash_and_bank' => $cashAndBank,
            'total_current_assets' => $totalCurrentAssets,
            'total_assets' => $totalAssets,
            'share_capital' => $shareCapital,
            'retained_earnings' => $retainedEarnings,
            'total_equity' => $totalEquity,
            'long_term_liabilities' => $longTermLiabilities,
            'accounts_payable' => $accountsPayable,
            'tax_liabilities' => $taxLiabilities,
            'vat_liabilities' => $vatLiabilities,
            'other_current_liabilities' => $otherCurrentLiabilities,
            'total_current_liabilities' => $totalCurrentLiabilities,
            'total_liabilities' => $totalLiabilities,
        ];
    }

    /**
     * Get key ratios (nyckeltal).
     */
    public function getKeyRatios(): array
    {
        $incomeStatement = $this->getIncomeStatement();
        $balanceSheet = $this->getBalanceSheet();

        $netSales = $incomeStatement['net_sales'];
        $yearResult = $incomeStatement['year_result'];
        $totalAssets = $balanceSheet['total_assets'];
        $totalEquity = $balanceSheet['total_equity'] + $yearResult;

        // Profit margin (vinstmarginal)
        $profitMargin = $netSales > 0 ? round(($yearResult / $netSales) * 100, 1) : 0.0;

        // Equity ratio (soliditet)
        $equityRatio = $totalAssets > 0 ? round(($totalEquity / $totalAssets) * 100, 1) : 0.0;

        // Return on equity (räntabilitet på eget kapital)
        $returnOnEquity = $totalEquity > 0 ? round(($yearResult / $totalEquity) * 100, 1) : 0.0;

        return [
            'profit_margin' => $profitMargin,
            'equity_ratio' => $equityRatio,
            'return_on_equity' => $returnOnEquity,
        ];
    }

    /**
     * Get company information.
     */
    public function getCompanyInfo(): array
    {
        return [
            'name' => $this->organization->name,
            'org_number' => $this->organization->org_number,
            'fiscal_year_start' => $this->fiscalYear->start_date->format('Y-m-d'),
            'fiscal_year_end' => $this->fiscalYear->end_date->format('Y-m-d'),
            'fiscal_year_name' => $this->fiscalYear->name,
        ];
    }

    /**
     * Generate complete K2 annual report structure.
     */
    public function generateK2Report(): array
    {
        return [
            'company_info' => $this->getCompanyInfo(),
            'income_statement' => $this->getIncomeStatement(),
            'balance_sheet' => $this->getBalanceSheet(),
            'key_ratios' => $this->getKeyRatios(),
        ];
    }

    /**
     * Get account totals for income statement (only current fiscal year).
     */
    protected function getAccountTotals(): array
    {
        return Transaction::query()
            ->join('vouchers', 'transactions.voucher_id', '=', 'vouchers.id')
            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
            ->where('vouchers.organization_id', $this->organization->id)
            ->where('vouchers.fiscal_year_id', $this->fiscalYear->id)
            ->select(
                'accounts.number',
                DB::raw('SUM(transactions.debit) as total_debit'),
                DB::raw('SUM(transactions.credit) as total_credit')
            )
            ->groupBy('accounts.number')
            ->get()
            ->keyBy('number')
            ->toArray();
    }

    /**
     * Get account totals for balance sheet (all transactions up to end of fiscal year).
     */
    protected function getAccountTotalsForBalanceSheet(): array
    {
        return Transaction::query()
            ->join('vouchers', 'transactions.voucher_id', '=', 'vouchers.id')
            ->join('accounts', 'transactions.account_id', '=', 'accounts.id')
            ->where('vouchers.organization_id', $this->organization->id)
            ->whereDate('vouchers.date', '<=', $this->fiscalYear->end_date)
            ->whereIn('accounts.type', ['asset', 'liability', 'equity'])
            ->select(
                'accounts.number',
                DB::raw('SUM(transactions.debit) as total_debit'),
                DB::raw('SUM(transactions.credit) as total_credit')
            )
            ->groupBy('accounts.number')
            ->get()
            ->keyBy('number')
            ->toArray();
    }

    /**
     * Sum totals for accounts in a given range.
     */
    protected function sumByAccountRange(array $accountTotals, string $from, string $to, string $type): float
    {
        $sum = 0.0;

        foreach ($accountTotals as $number => $totals) {
            if ($number >= $from && $number <= $to) {
                if ($type === 'debit') {
                    $sum += ($totals['total_debit'] ?? 0) - ($totals['total_credit'] ?? 0);
                } else {
                    $sum += ($totals['total_credit'] ?? 0) - ($totals['total_debit'] ?? 0);
                }
            }
        }

        return $sum;
    }
}
