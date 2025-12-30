<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    protected $fillable = [
        'voucher_id',
        'filename',
        'path',
        'mime_type',
        'size',
        'ocr_text',
        'ocr_data',
        'ocr_processed_at',
    ];

    protected $casts = [
        'size' => 'integer',
        'ocr_data' => 'array',
        'ocr_processed_at' => 'datetime',
    ];

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function isOcrProcessed(): bool
    {
        return $this->ocr_processed_at !== null;
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }

    public function humanReadableSize(): string
    {
        $bytes = $this->size;

        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024)) . ' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024) . ' KB';
        }

        return $bytes . ' B';
    }
}
