<?php

namespace App\Livewire\Vouchers;

use App\Models\Account;
use App\Models\Voucher;
use Livewire\Component;
use Livewire\WithPagination;

class VoucherIndex extends Component
{
    use WithPagination;

    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public ?string $search = null;
    public ?int $accountId = null;

    protected $queryString = [
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'search' => ['except' => ''],
        'accountId' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingDateFrom()
    {
        $this->resetPage();
    }

    public function updatingDateTo()
    {
        $this->resetPage();
    }

    public function updatingAccountId()
    {
        $this->resetPage();
    }

    public function render()
    {
        $organizationId = session('current_organization_id');

        $query = Voucher::where('organization_id', $organizationId)
            ->with(['transactions.account'])
            ->orderBy('date', 'desc')
            ->orderBy('voucher_number', 'desc');

        if ($this->dateFrom) {
            $query->whereDate('date', '>=', $this->dateFrom);
        }

        if ($this->dateTo) {
            $query->whereDate('date', '<=', $this->dateTo);
        }

        if ($this->search) {
            $query->where('description', 'like', '%' . $this->search . '%');
        }

        if ($this->accountId) {
            $query->whereHas('transactions', function ($q) {
                $q->where('account_id', $this->accountId);
            });
        }

        $vouchers = $query->paginate(25);

        $accounts = Account::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        return view('livewire.vouchers.voucher-index', [
            'vouchers' => $vouchers,
            'accounts' => $accounts,
        ]);
    }
}
