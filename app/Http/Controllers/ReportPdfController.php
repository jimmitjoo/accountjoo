<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\FiscalYear;
use App\Models\Organization;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Models\ManagementReport;
use App\Services\AnnualReportService;
use App\Services\VatReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportPdfController extends Controller
{
    public function journal(Request $request)
    {
        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        $dateFrom = $request->get('dateFrom');
        $dateTo = $request->get('dateTo');

        if (!$dateFrom || !$dateTo) {
            $fiscalYear = FiscalYear::find($fiscalYearId);
            if ($fiscalYear) {
                $dateFrom = $dateFrom ?? $fiscalYear->start_date->format('Y-m-d');
                $dateTo = $dateTo ?? $fiscalYear->end_date->format('Y-m-d');
            }
        }

        $query = Voucher::where('organization_id', $organizationId)
            ->with(['transactions.account'])
            ->orderBy('date')
            ->orderBy('voucher_number');

        if ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        }

        $vouchers = $query->get();
        $totalDebit = $vouchers->flatMap->transactions->sum('debit');
        $totalCredit = $vouchers->flatMap->transactions->sum('credit');

        $pdf = Pdf::loadView('pdf.journal', [
            'vouchers' => $vouchers,
            'totalDebit' => $totalDebit,
            'totalCredit' => $totalCredit,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'organization' => \App\Models\Organization::find($organizationId),
        ]);

        return $pdf->stream('dagbok.pdf');
    }

    public function incomeStatement(Request $request)
    {
        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        $dateFrom = $request->get('dateFrom');
        $dateTo = $request->get('dateTo');

        if (!$dateFrom || !$dateTo) {
            $fiscalYear = FiscalYear::find($fiscalYearId);
            if ($fiscalYear) {
                $dateFrom = $dateFrom ?? $fiscalYear->start_date->format('Y-m-d');
                $dateTo = $dateTo ?? $fiscalYear->end_date->format('Y-m-d');
            }
        }

        $query = Transaction::query()
            ->whereHas('voucher', function ($q) use ($organizationId, $dateFrom, $dateTo) {
                $q->where('organization_id', $organizationId);
                if ($dateFrom) {
                    $q->whereDate('date', '>=', $dateFrom);
                }
                if ($dateTo) {
                    $q->whereDate('date', '<=', $dateTo);
                }
            })
            ->with(['account', 'voucher']);

        $transactions = $query->get();

        $accountTotals = $transactions->groupBy('account_id')->map(function ($group) {
            $account = $group->first()->account;
            $debit = $group->sum('debit');
            $credit = $group->sum('credit');

            return [
                'account' => $account,
                'balance' => $account->type === 'revenue' ? $credit - $debit : $debit - $credit,
            ];
        })->filter(fn($item) => $item['balance'] != 0);

        $revenueAccounts = $accountTotals->filter(fn($item) => $item['account']->type === 'revenue')
            ->sortBy(fn($item) => $item['account']->number);
        $expenseAccounts = $accountTotals->filter(fn($item) => $item['account']->type === 'expense')
            ->sortBy(fn($item) => $item['account']->number);

        $totalRevenue = $revenueAccounts->sum('balance');
        $totalExpenses = $expenseAccounts->sum('balance');
        $netResult = $totalRevenue - $totalExpenses;

        $pdf = Pdf::loadView('pdf.income-statement', [
            'revenueAccounts' => $revenueAccounts,
            'expenseAccounts' => $expenseAccounts,
            'totalRevenue' => $totalRevenue,
            'totalExpenses' => $totalExpenses,
            'netResult' => $netResult,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'organization' => \App\Models\Organization::find($organizationId),
        ]);

        return $pdf->stream('resultatrakning.pdf');
    }

    public function balanceSheet(Request $request)
    {
        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        $asOfDate = $request->get('asOfDate');

        if (!$asOfDate) {
            $fiscalYear = FiscalYear::find($fiscalYearId);
            if ($fiscalYear) {
                $asOfDate = $fiscalYear->end_date->format('Y-m-d');
            }
        }

        $query = Transaction::query()
            ->whereHas('voucher', function ($q) use ($organizationId, $asOfDate) {
                $q->where('organization_id', $organizationId);
                if ($asOfDate) {
                    $q->whereDate('date', '<=', $asOfDate);
                }
            })
            ->with(['account', 'voucher']);

        $transactions = $query->get();

        $accountTotals = $transactions->groupBy('account_id')->map(function ($group) {
            $account = $group->first()->account;
            $debit = $group->sum('debit');
            $credit = $group->sum('credit');

            $balance = match ($account->type) {
                'asset', 'expense' => $debit - $credit,
                'liability', 'equity', 'revenue' => $credit - $debit,
                default => 0,
            };

            return [
                'account' => $account,
                'balance' => $balance,
            ];
        })->filter(fn($item) => $item['balance'] != 0);

        $assetAccounts = $accountTotals->filter(fn($item) => $item['account']->type === 'asset')
            ->sortBy(fn($item) => $item['account']->number);
        $liabilityAccounts = $accountTotals->filter(fn($item) => $item['account']->type === 'liability')
            ->sortBy(fn($item) => $item['account']->number);
        $equityAccounts = $accountTotals->filter(fn($item) => $item['account']->type === 'equity')
            ->sortBy(fn($item) => $item['account']->number);

        $revenueTotal = $accountTotals->filter(fn($item) => $item['account']->type === 'revenue')->sum('balance');
        $expenseTotal = $accountTotals->filter(fn($item) => $item['account']->type === 'expense')->sum('balance');
        $currentYearResult = $revenueTotal - $expenseTotal;

        $totalAssets = $assetAccounts->sum('balance');
        $totalLiabilities = $liabilityAccounts->sum('balance');
        $totalEquity = $equityAccounts->sum('balance') + $currentYearResult;

        $pdf = Pdf::loadView('pdf.balance-sheet', [
            'assetAccounts' => $assetAccounts,
            'liabilityAccounts' => $liabilityAccounts,
            'equityAccounts' => $equityAccounts,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $totalLiabilities,
            'totalEquity' => $totalEquity,
            'currentYearResult' => $currentYearResult,
            'asOfDate' => $asOfDate,
            'organization' => \App\Models\Organization::find($organizationId),
        ]);

        return $pdf->stream('balansrakning.pdf');
    }

    public function generalLedger(Request $request)
    {
        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        $accountId = $request->get('accountId');
        $dateFrom = $request->get('dateFrom');
        $dateTo = $request->get('dateTo');

        if (!$dateFrom || !$dateTo) {
            $fiscalYear = FiscalYear::find($fiscalYearId);
            if ($fiscalYear) {
                $dateFrom = $dateFrom ?? $fiscalYear->start_date->format('Y-m-d');
                $dateTo = $dateTo ?? $fiscalYear->end_date->format('Y-m-d');
            }
        }

        $account = Account::find($accountId);

        // Calculate opening balance
        $openingBalance = 0;
        if ($account && $dateFrom) {
            $openingTransactions = Transaction::where('account_id', $accountId)
                ->whereHas('voucher', function ($q) use ($organizationId, $dateFrom) {
                    $q->where('organization_id', $organizationId)
                        ->whereDate('date', '<', $dateFrom);
                })
                ->get();

            $debitBefore = $openingTransactions->sum('debit');
            $creditBefore = $openingTransactions->sum('credit');

            $openingBalance = match ($account->type) {
                'asset', 'expense' => $debitBefore - $creditBefore,
                'liability', 'equity', 'revenue' => $creditBefore - $debitBefore,
                default => 0,
            };
        }

        // Get transactions for the period
        $transactions = collect();
        $periodDebit = 0;
        $periodCredit = 0;

        if ($account) {
            $query = Transaction::where('account_id', $accountId)
                ->whereHas('voucher', function ($q) use ($organizationId, $dateFrom, $dateTo) {
                    $q->where('organization_id', $organizationId);
                    if ($dateFrom) {
                        $q->whereDate('date', '>=', $dateFrom);
                    }
                    if ($dateTo) {
                        $q->whereDate('date', '<=', $dateTo);
                    }
                })
                ->with('voucher')
                ->get();

            $transactions = $query->sortBy(fn($t) => $t->voucher->date);
            $periodDebit = $transactions->sum('debit');
            $periodCredit = $transactions->sum('credit');
        }

        $closingBalance = $openingBalance;
        if ($account) {
            $closingBalance += match ($account->type) {
                'asset', 'expense' => $periodDebit - $periodCredit,
                'liability', 'equity', 'revenue' => $periodCredit - $periodDebit,
                default => 0,
            };
        }

        $pdf = Pdf::loadView('pdf.general-ledger', [
            'account' => $account,
            'transactions' => $transactions,
            'openingBalance' => $openingBalance,
            'closingBalance' => $closingBalance,
            'periodDebit' => $periodDebit,
            'periodCredit' => $periodCredit,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'organization' => Organization::find($organizationId),
        ]);

        return $pdf->stream('huvudbok.pdf');
    }

    public function vatReport(Request $request)
    {
        $organizationId = session('current_organization_id');
        $organization = Organization::find($organizationId);

        $start = $request->get('start');
        $end = $request->get('end');

        if (!$organization || !$start || !$end) {
            abort(400, 'Missing required parameters');
        }

        $service = new VatReportService($organization);
        $report = $service->calculate($start, $end);
        $skv4700 = $service->generateSkv4700($start, $end);

        $pdf = Pdf::loadView('pdf.vat-report', [
            'report' => $report,
            'skv4700' => $skv4700,
            'periodStart' => $start,
            'periodEnd' => $end,
            'organization' => $organization,
        ]);

        return $pdf->stream('momsrapport.pdf');
    }

    public function annualReport(Request $request)
    {
        $organizationId = session('current_organization_id');
        $organization = Organization::find($organizationId);
        $fiscalYearId = $request->get('fiscal_year_id', session('current_fiscal_year_id'));
        $fiscalYear = FiscalYear::find($fiscalYearId);

        if (!$organization || !$fiscalYear) {
            abort(400, 'Missing required parameters');
        }

        $service = new AnnualReportService($organization, $fiscalYear);
        $report = $service->generateK2Report();

        $managementReport = ManagementReport::where('organization_id', $organization->id)
            ->where('fiscal_year_id', $fiscalYear->id)
            ->first();

        $pdf = Pdf::loadView('pdf.annual-report', [
            'companyInfo' => $report['company_info'],
            'incomeStatement' => $report['income_statement'],
            'balanceSheet' => $report['balance_sheet'],
            'keyRatios' => $report['key_ratios'],
            'managementReport' => $managementReport,
            'organization' => $organization,
            'fiscalYear' => $fiscalYear,
        ]);

        return $pdf->stream('arsredovisning.pdf');
    }
}
