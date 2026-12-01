<?php

namespace App\Http\Controllers\DataApi;

use App\Models\Recipient;
use App\Support\DataApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Infra\DataApi\Http\Concerns\RespondsWithDataPage;

/** GET /api/data/v1/recipients (read:recipients) – người nhận đang bật + nhóm/space. ?group=<slug>. */
class RecipientDataController
{
    use RespondsWithDataPage;

    public function index(Request $request): JsonResponse
    {
        $request->validate(['group' => ['nullable', 'string', 'max:50']]);

        $query = Recipient::query()->with(['groups', 'user.roles'])->where('is_active', true)->orderBy('name');
        if ($group = $request->query('group')) {
            $query->whereHas('groups', fn ($query) => $query->where('slug', $group));
        }

        return $this->dataPage($request, $query, null, fn (Recipient $r) => DataApiPresenter::recipient($r));
    }
}
