<?php

namespace Infra\DataApi\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Infra\DataApi\Models\DataApiLog;
use Infra\DataApi\Models\DataApiToken;
use Symfony\Component\HttpFoundation\Response;

/** Xác thực Bearer token của bên gọi + ghi nhật ký mỗi lần gọi (không ghi thân yêu cầu). */
class AuthenticateDataApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = (string) $request->bearerToken();
        $token = $plain !== '' ? DataApiToken::findActive($plain) : null;

        if (! $token) {
            $this->log($request, null, 401);

            return response()->json(['error' => 'unauthenticated'], 401);
        }

        $request->attributes->set('data_api_token', $token);
        $token->forceFill(['last_used_at' => now()])->saveQuietly();

        $response = $next($request);
        $this->log($request, $token, $response->getStatusCode());

        return $response;
    }

    private function log(Request $request, ?DataApiToken $token, int $status): void
    {
        DataApiLog::create([
            'token_id' => $token?->id,
            'client' => $token?->client ?? '-',
            'method' => $request->method(),
            'path' => '/'.ltrim($request->path(), '/'),
            'status' => $status,
            'created_at' => now(),
        ]);
    }
}
