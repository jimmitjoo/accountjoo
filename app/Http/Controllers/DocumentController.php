<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function download(Document $document)
    {
        $organizationId = session('current_organization_id');

        // Verify the document belongs to a voucher in the current organization
        if ($document->voucher->organization_id !== $organizationId) {
            abort(403);
        }

        return Storage::download($document->path, $document->filename);
    }

    public function show(Document $document)
    {
        $organizationId = session('current_organization_id');

        // Verify the document belongs to a voucher in the current organization
        if ($document->voucher->organization_id !== $organizationId) {
            abort(403);
        }

        return Storage::response($document->path);
    }
}
