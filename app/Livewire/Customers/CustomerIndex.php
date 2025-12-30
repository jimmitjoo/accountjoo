<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerIndex extends Component
{
    use WithPagination;

    public ?string $search = null;
    public bool $showInactive = true;

    protected $queryString = [
        'search' => ['except' => ''],
        'showInactive' => ['except' => true],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingShowInactive()
    {
        $this->resetPage();
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $query = Customer::where('organization_id', $organizationId)
            ->orderBy('name');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('org_number', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%');
            });
        }

        if (!$this->showInactive) {
            $query->where('is_active', true);
        }

        $customers = $query->paginate(25);

        return view('livewire.customers.customer-index', [
            'customers' => $customers,
        ]);
    }
}
