<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\OcrService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessOcrJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public Document $document
    ) {}

    public function handle(OcrService $ocrService): void
    {
        // Only process images and PDFs
        if (!$this->document->isImage() && !$this->document->isPdf()) {
            return;
        }

        // Get the full path to the file
        $filePath = Storage::path($this->document->path);

        if (!file_exists($filePath)) {
            return;
        }

        // For PDFs, we need to convert to image first (future enhancement)
        // For now, only process images
        if ($this->document->isPdf()) {
            // TODO: Convert PDF to image using ImageMagick or similar
            return;
        }

        try {
            // Extract text using OCR
            $text = $ocrService->extractText($filePath);

            // Parse the extracted data
            $data = $ocrService->parseReceiptData($text);

            // Update the document with OCR results
            $this->document->update([
                'ocr_text' => $text,
                'ocr_data' => $data,
                'ocr_processed_at' => now(),
            ]);
        } catch (\Exception $e) {
            // Log the error but don't fail the job completely
            \Log::error("OCR processing failed for document {$this->document->id}: " . $e->getMessage());

            $this->document->update([
                'ocr_text' => null,
                'ocr_data' => ['error' => $e->getMessage()],
                'ocr_processed_at' => now(),
            ]);
        }
    }
}
