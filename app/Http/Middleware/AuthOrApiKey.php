<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class AuthOrApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        // Already authenticated via session
        if (auth()->check()) {
            return $next($request);
        }

        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Authentication required.'], 401);
        }

        // Try Sanctum token first
        $accessToken = PersonalAccessToken::findToken($token);
        if ($accessToken) {
            $user = $accessToken->tokenable->withAccessToken($accessToken);
            $accessToken->forceFill(['last_used_at' => now()])->save();

            auth()->login($user);

            // Set user resolver so $request->user() works
            $request->setUserResolver(fn () => $user);

            return $next($request);
        }

        // Try API key
        $apiKey = ApiKey::findByKey($token);

        if (! $apiKey) {
            return response()->json(['message' => 'Invalid API key.'], 401);
        }

        if ($apiKey->isRevoked()) {
            return response()->json(['message' => 'API key has been revoked.'], 401);
        }

        $apiKey->markAsUsed();

        $user = $apiKey->user;
        auth()->login($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
