<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'org_number',
        'address',
        'postal_code',
        'city',
        'country',
        'email',
        'phone',
        'payment_term',
        'is_active',
    ];

    protected $casts = [
        'payment_term' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $attributes = [
        'country' => 'SE',
        'payment_term' => 30,
        'is_active' => true,
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
