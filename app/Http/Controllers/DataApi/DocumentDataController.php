<?php

namespace App\Http\Controllers\DataApi;

use App\Models\Document;
use App\Support\DataApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Infra\DataApi\Http\Concerns\RespondsWithDataPage;

/** GET /api/data/v1/documents (read:documents) – lọc ngày theo expires_on; ?expiring_within=<số ngày>. Không trả file scan. */
class DocumentDataController
{
    use RespondsWithDataPage;

    public function index(Request $request): JsonResponse
    {
        $request->validate(['expiring_within' => ['nullable', 'integer', 'min:0', 'max:3650']]);

        $query = Document::query()->with('owner.recipient')->orderBy('expires_on')->orderBy('id');
        if ($request->filled('expiring_within')) {
            $query->whereNotNull('expires_on')->whereDate('expires_on', '<=', today()->addDays((int) $request->query('expiring_within')));
        }

        return $this->dataPage($request, $query, 'expires_on', fn (Document $d) => DataApiPresenter::document($d));
    }
}
