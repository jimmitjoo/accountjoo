<?php

namespace App\Livewire\Invoices;

use App\Models\Invoice;
use Livewire\Component;
use Livewire\WithPagination;

class InvoiceIndex extends Component
{
    use WithPagination;

    public ?string $search = null;
    public ?string $status = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'status' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatus()
    {
        $this->resetPage();
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $query = Invoice::where('organization_id', $organizationId)
            ->with('customer')
            ->orderBy('invoice_date', 'desc')
            ->orderBy('invoice_number', 'desc');

        if ($this->search) {
            $query->whereHas('customer', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->status) {
            $query->where('status', $this->status);
        }

        $invoices = $query->paginate(25);

        return view('livewire.invoices.invoice-index', [
            'invoices' => $invoices,
        ]);
    }
}
