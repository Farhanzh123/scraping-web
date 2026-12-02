<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyScraperApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $providedToken = $request->bearerToken() ?: $request->header('X-API-Key');

        if (empty($providedToken)) {
            return response()->json([
                'message' => 'Unauthorized. Token API wajib disertakan.',
            ], 401);
        }

        // Cek token berbasis database
        $hash = hash('sha256', $providedToken);
        $tokenRecord = ApiToken::where('token_hash', $hash)
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->first();

        if ($tokenRecord) {
            $tokenRecord->update(['last_used_at' => now()]);
            $request->attributes->set('api_token_client', $tokenRecord->name);
            return $next($request);
        }

        // Fallback opsional ke token .env jika diperlukan
        $envToken = config('services.scraper_api.token');
        if (!empty($envToken) && hash_equals((string) $envToken, (string) $providedToken)) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Unauthorized. Token API tidak valid, kedaluwarsa, atau nonaktif.',
        ], 401);
    }
}