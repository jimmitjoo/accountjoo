<?php

namespace App\Livewire\BankImport;

use App\Models\Organization;
use App\Services\BankImportBookingService;
use App\Services\BankTransactionDuplicateDetector;
use App\Services\BankTransactionParser;
use App\Services\InvoiceMatcherService;
use Illuminate\Support\Facades\Session;
use Livewire\Component;
use Livewire\WithFileUploads;

class BankImportIndex extends Component
{
    use WithFileUploads;

    public $csvFile;
    public string $step = 'upload';
    public array $transactions = [];
    public ?string $detectedFormat = null;
    public array $selectedTransactions = [];
    public float $totalIncoming = 0;
    public float $totalOutgoing = 0;
    public array $invoiceMatches = [];
    public array $transactionAssignments = [];
    public array $duplicateWarnings = [];
    public int $bookedCount = 0;

    protected $rules = [
        'csvFile' => 'required|file|mimes:csv,txt',
    ];

    protected $messages = [
        'csvFile.required' => 'Välj en fil att ladda upp',
        'csvFile.mimes' => 'Filen måste vara en CSV-fil',
    ];

    public function processFile(): void
    {
        $this->validate();

        $content = file_get_contents($this->csvFile->getRealPath());

        $parser = new BankTransactionParser();
        $this->detectedFormat = $parser->detectFormat($content);

        if ($this->detectedFormat === null) {
            $this->addError('csvFile', 'Kunde inte tolka filen. Kontrollera att det är en giltig bankfil.');
            return;
        }

        $this->transactions = $parser->parse($content);

        if (empty($this->transactions)) {
            $this->addError('csvFile', 'Kunde inte tolka filen. Inga transaktioner hittades.');
            return;
        }

        $this->calculateTotals();
        $this->findInvoiceMatches();
        $this->findDuplicates();
        $this->step = 'preview';
    }

    protected function findDuplicates(): void
    {
        $organization = Organization::find(Session::get('current_organization_id'));

        if (!$organization) {
            return;
        }

        $detector = new BankTransactionDuplicateDetector($organization);
        $this->duplicateWarnings = $detector->checkTransactions($this->transactions);
    }

    protected function calculateTotals(): void
    {
        $this->totalIncoming = 0;
        $this->totalOutgoing = 0;

        foreach ($this->transactions as $transaction) {
            if ($transaction['amount'] > 0) {
                $this->totalIncoming += $transaction['amount'];
            } else {
                $this->totalOutgoing += $transaction['amount'];
            }
        }
    }

    protected function findInvoiceMatches(): void
    {
        $organization = Organization::find(Session::get('current_organization_id'));

        if (!$organization) {
            return;
        }

        $matcher = new InvoiceMatcherService($organization);
        $this->invoiceMatches = [];
        $this->transactionAssignments = [];

        foreach ($this->transactions as $index => $transaction) {
            $matches = $matcher->findMatches($transaction);
            $this->invoiceMatches[$index] = $matches;

            // Auto-assign if high confidence OCR match
            if (!empty($matches) && $matches[0]['match_type'] === 'ocr' && $matches[0]['confidence'] === 100) {
                $this->transactionAssignments[$index] = [
                    'invoice_id' => $matches[0]['invoice']->id,
                    'auto_matched' => true,
                ];
            }
        }
    }

    public function assignInvoice(int $transactionIndex, int $invoiceId): void
    {
        $this->transactionAssignments[$transactionIndex] = [
            'invoice_id' => $invoiceId,
            'auto_matched' => false,
        ];
    }

    public function unassignInvoice(int $transactionIndex): void
    {
        unset($this->transactionAssignments[$transactionIndex]);
    }

    public function resetUpload(): void
    {
        $this->step = 'upload';
        $this->transactions = [];
        $this->selectedTransactions = [];
        $this->detectedFormat = null;
        $this->totalIncoming = 0;
        $this->totalOutgoing = 0;
        $this->csvFile = null;
        $this->invoiceMatches = [];
        $this->transactionAssignments = [];
        $this->duplicateWarnings = [];
    }

    public function toggleTransaction(int $index): void
    {
        if (in_array($index, $this->selectedTransactions)) {
            $this->selectedTransactions = array_values(array_diff($this->selectedTransactions, [$index]));
        } else {
            $this->selectedTransactions[] = $index;
        }
    }

    public function selectAll(bool $includeDuplicates = false): void
    {
        if ($includeDuplicates) {
            $this->selectedTransactions = array_keys($this->transactions);
        } else {
            // Exclude transactions that are potential duplicates
            $this->selectedTransactions = array_values(
                array_diff(array_keys($this->transactions), array_keys($this->duplicateWarnings))
            );
        }
    }

    public function selectAllIncludingDuplicates(): void
    {
        $this->selectAll(true);
    }

    public function deselectAll(): void
    {
        $this->selectedTransactions = [];
    }

    public function formatAmount(float $amount): string
    {
        return number_format($amount, 2, ',', ' ');
    }

    public function openWizard(int $index): void
    {
        if (!isset($this->transactions[$index])) {
            return;
        }

        $this->dispatch('open-voucher-wizard', transaction: $this->transactions[$index]);
    }

    public string $errorMessage = '';

    public function bookSelected(): void
    {
        $this->errorMessage = '';

        if (empty($this->selectedTransactions)) {
            $this->errorMessage = 'Välj minst en transaktion att bokföra.';
            return;
        }

        $organization = Organization::find(Session::get('current_organization_id'));

        if (!$organization) {
            $this->errorMessage = 'Ingen organisation vald. Kontrollera dina inställningar.';
            return;
        }

        // Get selected transactions with their assignments
        $transactionsToBook = [];
        $assignments = [];

        foreach ($this->selectedTransactions as $index) {
            if (isset($this->transactions[$index])) {
                $transactionsToBook[] = $this->transactions[$index];
                $assignments[] = $this->transactionAssignments[$index] ?? [];
            }
        }

        try {
            $bookingService = new BankImportBookingService($organization);
            $bookingService->bookMultipleTransactions($transactionsToBook, $assignments);

            $this->bookedCount = count($transactionsToBook);
            $this->step = 'completed';
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Check what's missing
            $missingItems = [];

            // Check for fiscal year
            $firstDate = $transactionsToBook[0]['date'] ?? null;
            if ($firstDate) {
                $fiscalYear = \App\Models\FiscalYear::where('organization_id', $organization->id)
                    ->where('start_date', '<=', $firstDate)
                    ->where('end_date', '>=', $firstDate)
                    ->first();

                if (!$fiscalYear) {
                    $missingItems[] = "Räkenskapsår som täcker datumet {$firstDate}";
                }
            }

            // Check for required accounts
            $requiredAccounts = ['1930' => 'Företagskonto', '1510' => 'Kundfordringar', '2440' => 'Leverantörsskulder'];
            foreach ($requiredAccounts as $number => $name) {
                $account = \App\Models\Account::where('organization_id', $organization->id)
                    ->where('number', $number)
                    ->first();

                if (!$account) {
                    $missingItems[] = "Konto {$number} ({$name})";
                }
            }

            if (!empty($missingItems)) {
                $this->errorMessage = 'Bokföring misslyckades. Följande saknas: ' . implode(', ', $missingItems) . '.';
            } else {
                $this->errorMessage = 'Bokföring misslyckades. Kontrollera att räkenskapsår och konton är konfigurerade.';
            }
        } catch (\Exception $e) {
            $this->errorMessage = 'Ett fel uppstod vid bokföring: ' . $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.bank-import.bank-import-index')
            ->layout('layouts.app');
    }
}
