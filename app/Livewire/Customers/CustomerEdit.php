<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Livewire\Component;

class CustomerEdit extends Component
{
    public Customer $customer;

    public ?string $name = null;
    public ?string $orgNumber = null;
    public ?string $address = null;
    public ?string $postalCode = null;
    public ?string $city = null;
    public string $country = 'SE';
    public ?string $email = null;
    public ?string $phone = null;
    public int $paymentTerm = 30;
    public bool $isActive = true;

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
            'isActive' => 'boolean',
        ];
    }

    public function mount(Customer $customer)
    {
        $this->customer = $customer;
        $this->name = $customer->name;
        $this->orgNumber = $customer->org_number;
        $this->address = $customer->address;
        $this->postalCode = $customer->postal_code;
        $this->city = $customer->city;
        $this->country = $customer->country;
        $this->email = $customer->email;
        $this->phone = $customer->phone;
        $this->paymentTerm = $customer->payment_term;
        $this->isActive = $customer->is_active;
    }

    public function save()
    {
        $this->validate();

        $this->customer->update([
            'name' => $this->name,
            'org_number' => $this->orgNumber,
            'address' => $this->address,
            'postal_code' => $this->postalCode,
            'city' => $this->city,
            'country' => $this->country,
            'email' => $this->email,
            'phone' => $this->phone,
            'payment_term' => $this->paymentTerm,
            'is_active' => $this->isActive,
        ]);

        session()->flash('message', 'Kunden har uppdaterats.');
        return redirect()->route('customers.index');
    }

    public function delete()
    {
        if ($this->customer->invoices()->exists()) {
            $this->addError('delete', 'Kunden har fakturor och kan inte raderas.');
            return;
        }

        $this->customer->delete();

        session()->flash('message', 'Kunden har raderats.');
        return redirect()->route('customers.index');
    }

    public function render()
    {
        return view('livewire.customers.customer-edit');
    }
}
