<?php

namespace Infra\DataApi\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Dùng: ->middleware('data-api.scope:read:tasks'). Phải đứng sau middleware 'data-api'. */
class RequireScope
{
    public function handle(Request $request, Closure $next, string ...$parts): Response
    {
        // Laravel tách tham số middleware theo dấu phẩy, không theo ':' → ghép lại phòng khi scope bị tách.
        $scope = implode(':', $parts);
        $token = $request->attributes->get('data_api_token');

        if (! $token || ! $token->can($scope)) {
            return response()->json(['error' => 'forbidden', 'scope' => $scope], 403);
        }

        return $next($request);
    }
}
