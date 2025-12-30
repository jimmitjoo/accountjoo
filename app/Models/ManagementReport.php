<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManagementReport extends Model
{
    protected $fillable = [
        'organization_id',
        'fiscal_year_id',
        'business_description',
        'significant_events',
        'future_outlook',
        'ownership_structure',
        'number_of_employees',
        'average_employees',
        'profit_appropriation',
        'other_disclosures',
    ];

    protected $casts = [
        'number_of_employees' => 'integer',
        'average_employees' => 'decimal:1',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }
}
