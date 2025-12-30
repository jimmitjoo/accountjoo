<?php

namespace App\Livewire\Vouchers;

use App\Jobs\ProcessOcrJob;
use App\Models\Account;
use App\Models\Document;
use App\Models\FiscalYear;
use App\Models\Transaction;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

class VoucherCreate extends Component
{
    use WithFileUploads;

    public ?string $date = null;
    public ?string $description = null;
    public array $rows = [];
    public $documents = [];

    public float $totalDebit = 0;
    public float $totalCredit = 0;
    public bool $isBalanced = false;

    protected $rules = [
        'date' => 'required|date',
        'description' => 'nullable|string|max:255',
        'rows.*.account_id' => 'required|exists:accounts,id',
        'rows.*.description' => 'nullable|string|max:255',
        'rows.*.debit' => 'nullable|numeric|min:0',
        'rows.*.credit' => 'nullable|numeric|min:0',
        'documents.*' => 'nullable|file|mimes:jpg,jpeg,png,gif,pdf|max:10240',
    ];

    public function mount()
    {
        $this->date = now()->format('Y-m-d');
        $this->rows = [
            $this->emptyRow(),
            $this->emptyRow(),
        ];
    }

    public function updated($propertyName)
    {
        if (str_starts_with($propertyName, 'rows.')) {
            $this->calculateTotals();
        }
    }

    public function addRow()
    {
        $this->rows[] = $this->emptyRow();
    }

    public function removeRow($index)
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->calculateTotals();
    }

    private function emptyRow(): array
    {
        return [
            'account_id' => null,
            'description' => null,
            'debit' => null,
            'credit' => null,
        ];
    }

    private function calculateTotals()
    {
        $this->totalDebit = collect($this->rows)->sum(fn($row) => (float) ($row['debit'] ?? 0));
        $this->totalCredit = collect($this->rows)->sum(fn($row) => (float) ($row['credit'] ?? 0));
        $this->isBalanced = abs($this->totalDebit - $this->totalCredit) < 0.01;
    }

    public function save()
    {
        $this->validate();

        $organizationId = session('current_organization_id');
        $fiscalYearId = session('current_fiscal_year_id');

        $fiscalYear = FiscalYear::find($fiscalYearId);

        // Validate fiscal year is not locked
        if ($fiscalYear->is_locked) {
            $this->addError('fiscal_year', 'Räkenskapsåret är låst.');
            return;
        }

        // Validate date is within fiscal year
        $date = \Carbon\Carbon::parse($this->date);
        if ($date->lt($fiscalYear->start_date) || $date->gt($fiscalYear->end_date)) {
            $this->addError('date', 'Datumet måste vara inom räkenskapsåret.');
            return;
        }

        // Validate at least 2 rows
        $validRows = collect($this->rows)->filter(fn($row) => 
            $row['account_id'] && ($row['debit'] > 0 || $row['credit'] > 0)
        );

        if ($validRows->count() < 2) {
            $this->addError('rows', 'Minst två transaktionsrader krävs.');
            return;
        }

        // Validate balance
        $this->calculateTotals();
        if (!$this->isBalanced) {
            $this->addError('balance', 'Verifikatet är inte balanserat.');
            return;
        }

        DB::transaction(function () use ($organizationId, $fiscalYearId, $validRows) {
            // Get next voucher number
            $maxNumber = Voucher::where('organization_id', $organizationId)
                ->where('fiscal_year_id', $fiscalYearId)
                ->max('voucher_number') ?? 0;

            $voucher = Voucher::create([
                'organization_id' => $organizationId,
                'fiscal_year_id' => $fiscalYearId,
                'voucher_number' => $maxNumber + 1,
                'date' => $this->date,
                'description' => $this->description,
            ]);

            foreach ($validRows as $row) {
                Transaction::create([
                    'voucher_id' => $voucher->id,
                    'account_id' => $row['account_id'],
                    'description' => $row['description'],
                    'debit' => $row['debit'] ?? 0,
                    'credit' => $row['credit'] ?? 0,
                ]);
            }

            // Store uploaded documents
            foreach ($this->documents as $file) {
                $path = $file->store("documents/{$organizationId}/{$voucher->id}");

                $document = Document::create([
                    'voucher_id' => $voucher->id,
                    'filename' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);

                // Dispatch OCR processing job
                ProcessOcrJob::dispatch($document);
            }
        });

        session()->flash('message', 'Verifikatet har sparats.');
        return redirect()->route('vouchers.index');
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $accounts = Account::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        return view('livewire.vouchers.voucher-create', [
            'accounts' => $accounts,
        ]);
    }
}
