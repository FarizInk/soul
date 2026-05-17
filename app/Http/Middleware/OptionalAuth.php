<?php

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class OptionalAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        // Already authenticated via session
        if (auth()->check()) {
            return $next($request);
        }

        // Attempt to authenticate if token is provided, but don't require it
        $token = $request->bearerToken();

        if ($token) {
            try {
                // Try Sanctum token first
                $accessToken = PersonalAccessToken::findToken($token);

                if ($accessToken) {
                    $isExpired = $accessToken->expires_at && $accessToken->expires_at->isPast();

                    if (! $isExpired) {
                        $accessToken->last_used_at = now();
                        $accessToken->save();

                        $user = $accessToken->tokenable;

                        Auth::guard('sanctum')->setUser($user);
                        $request->setUserResolver(fn ($guard = null) => $user);
                        Auth::setUser($user);

                        return $next($request);
                    }
                }

                // Try API key
                $apiKey = ApiKey::findByKey($token);

                if ($apiKey && ! $apiKey->isRevoked()) {
                    $apiKey->markAsUsed();

                    $user = $apiKey->user;
                    Auth::login($user);
                    $request->setUserResolver(fn () => $user);

                    return $next($request);
                }
            } catch (\Exception $e) {
                // Ignore auth errors, continue as guest
            }
        }

        return $next($request);
    }
}
