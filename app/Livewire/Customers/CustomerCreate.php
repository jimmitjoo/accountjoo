<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Livewire\Component;

class CustomerCreate extends Component
{
    public ?string $name = null;
    public ?string $orgNumber = null;
    public ?string $address = null;
    public ?string $postalCode = null;
    public ?string $city = null;
    public string $country = 'SE';
    public ?string $email = null;
    public ?string $phone = null;
    public int $paymentTerm = 30;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'orgNumber' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'postalCode' => 'nullable|string|max:20',
            'city' => 'nullable|string|max:100',
            'country' => 'required|string|size:2',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'paymentTerm' => 'required|integer|min:0|max:365',
        ];
    }

    public function save()
    {
        $this->validate();

        $organizationId = session('current_organization_id');

        Customer::create([
            'organization_id' => $organizationId,
            'name' => $this->name,
            'org_number' => $this->orgNumber,
            'address' => $this->address,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'country' => $this->country,
            'email' => $this->email,
            'phone' => $this->phone,
            'payment_term' => $this->paymentTerm,
        ]);

        session()->flash('message', 'Kunden har skapats.');
        return redirect()->route('customers.index');
    }

    public function render()
    {
        return view('livewire.customers.customer-create');
    }
}
