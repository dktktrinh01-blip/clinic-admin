<?php

namespace App\Http\Controllers\DataApi;

use App\Models\Summary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * POST /api/data/v1/summaries (write:summaries) – clinic-manager ĐẨY số gộp (DATA-ZONES luật 1–2). Chưa dùng ở pha 1.
 * Thân: {"kind": "revenue_by_doctor", "period": "2026-11", "items": [{"key": "bs-01", "metrics": {"revenue": 1000000, "visits": 12}}]}
 * CHỈ số: key là mã [a-z0-9._-] (không nhận tên / SĐT), metrics chỉ nhận số. Trường lạ → 422. Gửi lại cùng (kind, period, key) = ghi đè.
 */
class SummaryController
{
    private const ALLOWED_TOP = ['kind', 'period', 'items'];

    private const ALLOWED_ITEM = ['key', 'metrics'];

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'string', 'regex:/^[a-z0-9_]{1,64}$/'],
            'period' => ['required', 'string', 'regex:/^\d{4}-\d{2}(-\d{2})?$/'],
            'items' => ['required', 'array', 'min:1', 'max:1000'],
            'items.*' => ['required', 'array'],
            'items.*.key' => ['required', 'string', 'regex:/^[a-z0-9._-]{1,64}$/'],
            'items.*.metrics' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.metrics.*' => ['required', 'numeric'],
        ], [
            'items.*.key.regex' => 'key chỉ là mã [a-z0-9._-] – không gửi tên / SĐT.',
            'items.*.metrics.*.numeric' => 'metrics chỉ nhận số gộp.',
        ]);

        $this->rejectExtraFields($request->all());

        $source = $request->attributes->get('data_api_token')?->client ?? '-';
        DB::transaction(function () use ($data, $source): void {
            foreach ($data['items'] as $item) {
                Summary::updateOrCreate(
                    ['source' => $source, 'kind' => $data['kind'], 'period' => $data['period'], 'key' => $item['key']],
                    ['metrics' => array_map(fn ($v) => $v + 0, $item['metrics'])],
                );
            }
        });

        return response()->json(['data' => ['stored' => count($data['items'])]], 201);
    }

    /** Không nhận trường ngoài khuôn (vd. name, fullname, phone) ở bất kỳ cấp nào; tên chỉ số cũng phải là mã. */
    private function rejectExtraFields(array $input): void
    {
        $errors = [];
        foreach (array_diff(array_keys($input), self::ALLOWED_TOP) as $k) {
            $errors[$k] = "Trường không được nhận: {$k}";
        }
        foreach ((array) ($input['items'] ?? []) as $i => $item) {
            foreach (array_diff(array_keys((array) $item), self::ALLOWED_ITEM) as $k) {
                $errors["items.{$i}.{$k}"] = "Trường không được nhận: {$k}";
            }
            foreach (array_keys((array) ($item['metrics'] ?? [])) as $m) {
                if (! preg_match('/^[a-z0-9_]{1,64}$/', (string) $m)) {
                    $errors["items.{$i}.metrics"] = "Tên chỉ số sai khuôn: {$m}";
                }
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }
}
