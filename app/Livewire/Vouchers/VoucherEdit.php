<?php

namespace App\Livewire\Vouchers;

use App\Jobs\ProcessOcrJob;
use App\Models\Account;
use App\Models\Document;
use App\Models\FiscalYear;
use App\Models\Transaction;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class VoucherEdit extends Component
{
    use WithFileUploads;

    public Voucher $voucher;
    public ?string $date = null;
    public ?string $description = null;
    public array $rows = [];
    public bool $isLocked = false;
    public $newDocuments = [];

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
        'newDocuments.*' => 'nullable|file|mimes:jpg,jpeg,png,gif,pdf|max:10240',
    ];

    public function mount(Voucher $voucher)
    {
        $this->voucher = $voucher;
        $this->date = $voucher->date->format('Y-m-d');
        $this->description = $voucher->description;
        $this->isLocked = $voucher->fiscalYear->is_locked;

        $this->rows = $voucher->transactions->map(fn($t) => [
            'id' => $t->id,
            'account_id' => $t->account_id,
            'description' => $t->description,
            'debit' => $t->debit > 0 ? $t->debit : null,
            'credit' => $t->credit > 0 ? $t->credit : null,
        ])->toArray();

        $this->calculateTotals();
    }

    public function updated($propertyName)
    {
        if (str_starts_with($propertyName, 'rows.')) {
            $this->calculateTotals();
        }
    }

    public function addRow()
    {
        $this->rows[] = [
            'id' => null,
            'account_id' => null,
            'description' => null,
            'debit' => null,
            'credit' => null,
        ];
    }

    public function removeRow($index)
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->calculateTotals();
    }

    private function calculateTotals()
    {
        $this->totalDebit = collect($this->rows)->sum(fn($row) => (float) ($row['debit'] ?? 0));
        $this->totalCredit = collect($this->rows)->sum(fn($row) => (float) ($row['credit'] ?? 0));
        $this->isBalanced = abs($this->totalDebit - $this->totalCredit) < 0.01;
    }

    public function save()
    {
        if ($this->isLocked) {
            $this->addError('fiscal_year', 'Räkenskapsåret är låst.');
            return;
        }

        $this->validate();

        $fiscalYear = $this->voucher->fiscalYear;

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

        $organizationId = session('current_organization_id');

        DB::transaction(function () use ($validRows, $organizationId) {
            $this->voucher->update([
                'date' => $this->date,
                'description' => $this->description,
            ]);

            // Delete removed transactions
            $existingIds = $validRows->pluck('id')->filter()->toArray();
            Transaction::where('voucher_id', $this->voucher->id)
                ->whereNotIn('id', $existingIds)
                ->delete();

            // Update or create transactions
            foreach ($validRows as $row) {
                if ($row['id']) {
                    Transaction::where('id', $row['id'])->update([
                        'account_id' => $row['account_id'],
                        'description' => $row['description'],
                        'debit' => $row['debit'] ?? 0,
                        'credit' => $row['credit'] ?? 0,
                    ]);
                } else {
                    Transaction::create([
                        'voucher_id' => $this->voucher->id,
                        'account_id' => $row['account_id'],
                        'description' => $row['description'],
                        'debit' => $row['debit'] ?? 0,
                        'credit' => $row['credit'] ?? 0,
                    ]);
                }
            }

            // Store new uploaded documents
            foreach ($this->newDocuments as $file) {
                $path = $file->store("documents/{$organizationId}/{$this->voucher->id}");

                $document = Document::create([
                    'voucher_id' => $this->voucher->id,
                    'filename' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);

                // Dispatch OCR processing job
                ProcessOcrJob::dispatch($document);
            }
        });

        session()->flash('message', 'Verifikatet har uppdaterats.');
        return redirect()->route('vouchers.index');
    }

    public function delete()
    {
        if ($this->isLocked) {
            $this->addError('fiscal_year', 'Kan inte radera verifikat i låst räkenskapsår.');
            return;
        }

        $this->voucher->delete();

        session()->flash('message', 'Verifikatet har raderats.');
        return redirect()->route('vouchers.index');
    }

    public function deleteDocument($documentId)
    {
        if ($this->isLocked) {
            $this->addError('fiscal_year', 'Kan inte radera dokument i låst räkenskapsår.');
            return;
        }

        $document = Document::where('id', $documentId)
            ->where('voucher_id', $this->voucher->id)
            ->first();

        if ($document) {
            Storage::delete($document->path);
            $document->delete();
        }
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $accounts = Account::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $documents = $this->voucher->documents()->get();

        return view('livewire.vouchers.voucher-edit', [
            'accounts' => $accounts,
            'documents' => $documents,
        ]);
    }
}
