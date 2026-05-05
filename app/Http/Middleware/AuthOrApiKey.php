<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthOrApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        // Already authenticated via session/sanctum
        if (auth()->check()) {
            return $next($request);
        }

        // Try API key
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Authentication required.'], 401);
        }

        // Try Sanctum token authentication first
        if (auth('sanctum')->user()) {
            return $next($request);
        }

        $apiKey = ApiKey::findByKey($token);

        if (! $apiKey) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        if ($apiKey->isRevoked()) {
            return response()->json(['message' => 'API key has been revoked.'], 401);
        }

        $apiKey->markAsUsed();

        auth()->login($apiKey->user);

        return $next($request);
    }
}
