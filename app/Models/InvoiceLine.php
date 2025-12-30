<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $fillable = [
        'invoice_id',
        'account_id',
        'description',
        'quantity',
        'unit_price',
        'vat_rate',
    ];

    protected $casts = [
        'quantity' => 'float',
        'unit_price' => 'decimal:2',
        'vat_rate' => 'integer',
    ];

    protected $attributes = [
        'vat_rate' => 25,
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function totalExcludingVat(): float
    {
        return $this->quantity * (float) $this->unit_price;
    }

    public function vatAmount(): float
    {
        return $this->totalExcludingVat() * ($this->vat_rate / 100);
    }

    public function totalIncludingVat(): float
    {
        return $this->totalExcludingVat() + $this->vatAmount();
    }
}
