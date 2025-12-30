<?php

namespace App\Livewire\Invoices;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class InvoiceEdit extends Component
{
    public Invoice $invoice;

    public ?int $customerId = null;
    public int $invoiceNumber = 1;
    public ?string $invoiceDate = null;
    public ?string $dueDate = null;
    public ?string $reference = null;
    public ?string $notes = null;
    public string $status = 'draft';
    public array $lines = [];
    public bool $isLocked = false;

    public float $totalExcludingVat = 0;
    public float $totalVat = 0;
    public float $totalIncludingVat = 0;

    protected function rules(): array
    {
        return [
            'customerId' => 'required|exists:customers,id',
            'invoiceDate' => 'required|date',
            'dueDate' => 'required|date|after_or_equal:invoiceDate',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.description' => 'required|string|max:255',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unitPrice' => 'required|numeric|min:0',
            'lines.*.vatRate' => 'required|integer|in:0,6,12,25',
            'lines.*.accountId' => 'nullable|exists:accounts,id',
        ];
    }

    public function mount(Invoice $invoice)
    {
        $this->invoice = $invoice;
        $this->customerId = $invoice->customer_id;
        $this->invoiceNumber = $invoice->invoice_number;
        $this->invoiceDate = $invoice->invoice_date->format('Y-m-d');
        $this->dueDate = $invoice->due_date->format('Y-m-d');
        $this->reference = $invoice->reference;
        $this->notes = $invoice->notes;
        $this->status = $invoice->status;
        $this->isLocked = !in_array($invoice->status, ['draft']);

        $this->lines = $invoice->lines->map(fn($line) => [
            'id' => $line->id,
            'description' => $line->description,
            'quantity' => (float) $line->quantity,
            'unitPrice' => $line->unit_price,
            'vatRate' => $line->vat_rate,
            'accountId' => $line->account_id,
            'lineTotal' => $line->totalExcludingVat(),
            'vatAmount' => $line->vatAmount(),
        ])->toArray();

        $this->calculateTotals();
    }

    public function updated($propertyName)
    {
        if (str_starts_with($propertyName, 'lines.')) {
            $this->calculateLineTotals();
            $this->calculateTotals();
        }
    }

    public function addLine()
    {
        $this->lines[] = $this->emptyLine();
    }

    public function removeLine($index)
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
        $this->calculateTotals();
    }

    private function emptyLine(): array
    {
        return [
            'id' => null,
            'description' => null,
            'quantity' => 1,
            'unitPrice' => 0,
            'vatRate' => 25,
            'accountId' => null,
            'lineTotal' => 0,
            'vatAmount' => 0,
        ];
    }

    private function calculateLineTotals()
    {
        foreach ($this->lines as $index => $line) {
            $quantity = (float) ($line['quantity'] ?? 0);
            $unitPrice = (float) ($line['unitPrice'] ?? 0);
            $vatRate = (int) ($line['vatRate'] ?? 25);

            $lineTotal = $quantity * $unitPrice;
            $vatAmount = $lineTotal * ($vatRate / 100);

            $this->lines[$index]['lineTotal'] = $lineTotal;
            $this->lines[$index]['vatAmount'] = $vatAmount;
        }
    }

    private function calculateTotals()
    {
        $this->totalExcludingVat = collect($this->lines)->sum('lineTotal');
        $this->totalVat = collect($this->lines)->sum('vatAmount');
        $this->totalIncludingVat = $this->totalExcludingVat + $this->totalVat;
    }

    public function save()
    {
        if ($this->isLocked) {
            $this->addError('status', 'Fakturan kan inte redigeras.');
            return;
        }

        $this->validate();

        DB::transaction(function () {
            $this->invoice->update([
                'customer_id' => $this->customerId,
                'invoice_date' => $this->invoiceDate,
                'due_date' => $this->dueDate,
                'reference' => $this->reference,
                'notes' => $this->notes,
            ]);

            // Delete removed lines
            $existingIds = collect($this->lines)->pluck('id')->filter()->toArray();
            InvoiceLine::where('invoice_id', $this->invoice->id)
                ->whereNotIn('id', $existingIds)
                ->delete();

            // Update or create lines
            foreach ($this->lines as $line) {
                if (!empty($line['id'])) {
                    InvoiceLine::where('id', $line['id'])->update([
                        'account_id' => $line['accountId'],
                        'description' => $line['description'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unitPrice'],
                        'vat_rate' => $line['vatRate'],
                    ]);
                } else {
                    InvoiceLine::create([
                        'invoice_id' => $this->invoice->id,
                        'account_id' => $line['accountId'],
                        'description' => $line['description'],
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unitPrice'],
                        'vat_rate' => $line['vatRate'],
                    ]);
                }
            }
        });

        session()->flash('message', 'Fakturan har uppdaterats.');
        return redirect()->route('invoices.index');
    }

    public function send()
    {
        if ($this->status !== 'draft') {
            return;
        }

        // Create voucher for the invoice
        $voucherService = app(\App\Services\InvoiceVoucherService::class);
        $voucherService->createVoucher($this->invoice);

        $this->invoice->update(['status' => 'sent']);
        $this->invoice->refresh();

        $this->status = 'sent';
        $this->isLocked = true;

        session()->flash('message', 'Fakturan har skickats och bokförts.');
    }

    public function markAsPaid()
    {
        if ($this->status !== 'sent') {
            return;
        }

        // Create payment voucher
        $voucherService = app(\App\Services\InvoiceVoucherService::class);
        $voucherService->createPaymentVoucher($this->invoice, now()->format('Y-m-d'));

        $this->invoice->refresh();
        $this->status = 'paid';

        session()->flash('message', 'Fakturan har markerats som betald och bokförts.');
    }

    public function delete()
    {
        if ($this->isLocked) {
            $this->addError('delete', 'Fakturan kan inte raderas.');
            return;
        }

        $this->invoice->delete();

        session()->flash('message', 'Fakturan har raderats.');
        return redirect()->route('invoices.index');
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $customers = Customer::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $accounts = Account::where('organization_id', $organizationId)
            ->where('type', 'revenue')
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        return view('livewire.invoices.invoice-edit', [
            'customers' => $customers,
            'accounts' => $accounts,
        ]);
    }
}
