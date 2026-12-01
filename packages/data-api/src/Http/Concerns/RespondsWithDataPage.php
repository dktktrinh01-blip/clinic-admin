<?php

namespace Infra\DataApi\Http\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Khuôn trả danh sách: lọc ?from=&to= theo cột ngày, phân trang ?page=&per_page= (≤200). */
trait RespondsWithDataPage
{
    protected function dataPage(Request $request, Builder $query, ?string $dateColumn = null, ?callable $map = null): JsonResponse
    {
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        if ($dateColumn) {
            if ($from = $request->query('from')) {
                $query->whereDate($dateColumn, '>=', $from);
            }
            if ($to = $request->query('to')) {
                $query->whereDate($dateColumn, '<=', $to);
            }
        }

        $page = $query->paginate((int) $request->query('per_page', 50));
        $items = $map ? collect($page->items())->map($map)->values() : $page->items();

        return response()->json([
            'data' => $items,
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }
}
