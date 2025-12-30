<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            if (empty($invoice->ocr_number) && $invoice->invoice_number) {
                $ocrService = app(\App\Services\OcrNumberService::class);
                $invoice->ocr_number = $ocrService->generate($invoice->invoice_number);
            }
        });
    }

    protected $fillable = [
        'organization_id',
        'customer_id',
        'voucher_id',
        'payment_voucher_id',
        'invoice_number',
        'ocr_number',
        'invoice_date',
        'due_date',
        'payment_date',
        'status',
        'reference',
        'notes',
    ];

    protected $casts = [
        'invoice_number' => 'integer',
        'invoice_date' => 'date',
        'due_date' => 'date',
        'payment_date' => 'date',
    ];

    protected $attributes = [
        'status' => 'draft',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function paymentVoucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'payment_voucher_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class);
    }

    public function totalExcludingVat(): float
    {
        return $this->lines->sum(fn (InvoiceLine $line) => $line->totalExcludingVat());
    }

    public function totalVat(): float
    {
        return $this->lines->sum(fn (InvoiceLine $line) => $line->vatAmount());
    }

    public function totalIncludingVat(): float
    {
        return $this->totalExcludingVat() + $this->totalVat();
    }
}
