<?php

namespace App\Livewire\Invoices;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class InvoiceCreate extends Component
{
    public ?int $customerId = null;
    public int $invoiceNumber = 1;
    public ?string $invoiceDate = null;
    public ?string $dueDate = null;
    public ?string $reference = null;
    public ?string $notes = null;
    public array $lines = [];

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

    public function mount()
    {
        $this->invoiceDate = now()->format('Y-m-d');
        $this->dueDate = now()->addDays(30)->format('Y-m-d');
        $this->lines = [$this->emptyLine()];

        $organizationId = session('current_organization_id');
        $maxNumber = Invoice::where('organization_id', $organizationId)->max('invoice_number') ?? 0;
        $this->invoiceNumber = $maxNumber + 1;
    }

    public function updatedCustomerId($value)
    {
        if ($value) {
            $customer = Customer::find($value);
            if ($customer) {
                $this->dueDate = now()->addDays($customer->payment_term)->format('Y-m-d');
            }
        }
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
        $this->validate();

        $organizationId = session('current_organization_id');

        DB::transaction(function () use ($organizationId) {
            $invoice = Invoice::create([
                'organization_id' => $organizationId,
                'customer_id' => $this->customerId,
                'invoice_number' => $this->invoiceNumber,
                'invoice_date' => $this->invoiceDate,
                'due_date' => $this->dueDate,
                'reference' => $this->reference,
                'notes' => $this->notes,
                'status' => 'draft',
            ]);

            foreach ($this->lines as $line) {
                InvoiceLine::create([
                    'invoice_id' => $invoice->id,
                    'account_id' => $line['accountId'],
                    'description' => $line['description'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['unitPrice'],
                    'vat_rate' => $line['vatRate'],
                ]);
            }
        });

        session()->flash('message', 'Fakturan har skapats.');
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

        return view('livewire.invoices.invoice-create', [
            'customers' => $customers,
            'accounts' => $accounts,
        ]);
    }
}
