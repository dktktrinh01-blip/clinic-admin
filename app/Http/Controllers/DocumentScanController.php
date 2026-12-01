<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Tải file scan giấy tờ – chỉ người có quyền xem giấy tờ. */
class DocumentScanController
{
    public function __invoke(Document $document): StreamedResponse
    {
        Gate::authorize('view', $document);
        abort_unless($document->scan_path && Storage::disk('scans')->exists($document->scan_path), 404);

        return Storage::disk('scans')->response($document->scan_path);
    }
}
