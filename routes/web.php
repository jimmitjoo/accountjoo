<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ReportPdfController;
use App\Livewire\BankImport\BankImportIndex;
use App\Livewire\Customers\CustomerCreate;
use App\Livewire\Settings\OrganizationSettings;
use App\Livewire\Sie\SieIndex;
use App\Livewire\Customers\CustomerEdit;
use App\Livewire\Customers\CustomerIndex;
use App\Livewire\Invoices\InvoiceCreate;
use App\Livewire\Invoices\InvoiceEdit;
use App\Livewire\Invoices\InvoiceIndex;
use App\Livewire\Reports\BalanceSheet;
use App\Livewire\Reports\GeneralLedger;
use App\Livewire\Reports\IncomeStatement;
use App\Livewire\Reports\Journal;
use App\Livewire\Reports\AnnualReport;
use App\Livewire\Reports\VatReport;
use App\Livewire\Vouchers\VoucherCreate;
use App\Livewire\Vouchers\VoucherEdit;
use App\Livewire\Vouchers\VoucherIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth'])->group(function () {
    Route::get('vouchers', VoucherIndex::class)->name('vouchers.index');
    Route::get('vouchers/create', VoucherCreate::class)->name('vouchers.create');
    Route::get('vouchers/{voucher}/edit', VoucherEdit::class)->name('vouchers.edit');

    // Customers
    Route::get('customers', CustomerIndex::class)->name('customers.index');
    Route::get('customers/create', CustomerCreate::class)->name('customers.create');
    Route::get('customers/{customer}/edit', CustomerEdit::class)->name('customers.edit');

    // Invoices
    Route::get('invoices', InvoiceIndex::class)->name('invoices.index');
    Route::get('invoices/create', InvoiceCreate::class)->name('invoices.create');
    Route::get('invoices/{invoice}/edit', InvoiceEdit::class)->name('invoices.edit');
    Route::get('invoices/{invoice}/pdf', [App\Http\Controllers\InvoicePdfController::class, 'show'])->name('invoices.pdf');

    // Reports
    Route::get('reports/general-ledger', GeneralLedger::class)->name('reports.general-ledger');
    Route::get('reports/journal', Journal::class)->name('reports.journal');
    Route::get('reports/income-statement', IncomeStatement::class)->name('reports.income-statement');
    Route::get('reports/balance-sheet', BalanceSheet::class)->name('reports.balance-sheet');
    Route::get('reports/vat-report', VatReport::class)->name('reports.vat-report');
    Route::get('reports/annual-report', AnnualReport::class)->name('reports.annual-report');

    // PDF exports
    Route::get('reports/general-ledger/pdf', [ReportPdfController::class, 'generalLedger'])->name('reports.general-ledger.pdf');
    Route::get('reports/journal/pdf', [ReportPdfController::class, 'journal'])->name('reports.journal.pdf');
    Route::get('reports/income-statement/pdf', [ReportPdfController::class, 'incomeStatement'])->name('reports.income-statement.pdf');
    Route::get('reports/balance-sheet/pdf', [ReportPdfController::class, 'balanceSheet'])->name('reports.balance-sheet.pdf');
    Route::get('reports/vat-report/pdf', [ReportPdfController::class, 'vatReport'])->name('reports.vat-report.pdf');
    Route::get('reports/annual-report/pdf', [ReportPdfController::class, 'annualReport'])->name('reports.annual-report.pdf');

    // Documents
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::get('documents/{document}', [DocumentController::class, 'show'])->name('documents.show');

    // Bank Import
    Route::get('bank-import', BankImportIndex::class)->name('bank-import.index');

    // SIE Import/Export
    Route::get('sie', SieIndex::class)->name('sie.index');

    // Settings
    Route::get('settings', OrganizationSettings::class)->name('settings.index');
});

require __DIR__.'/auth.php';
