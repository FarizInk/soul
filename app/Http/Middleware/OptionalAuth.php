<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class OptionalAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        // Attempt to authenticate if token is provided, but don't require it
        $token = $request->bearerToken();

        if ($token) {
            try {
                $accessToken = PersonalAccessToken::findToken($token);

                if ($accessToken) {
                    // Check if token is expired (has expires_at and it's in the past)
                    $isExpired = $accessToken->expires_at && $accessToken->expires_at->isPast();

                    if (! $isExpired) {
                        $accessToken->last_used_at = now();
                        $accessToken->save();

                        $user = $accessToken->tokenable;

                        // Set the authenticated user for both Auth and Request
                        Auth::guard('sanctum')->setUser($user);
                        $request->setUserResolver(fn ($guard = null) => $user);
                        Auth::setUser($user);
                    }
                }
            } catch (\Exception $e) {
                // Ignore auth errors, continue as guest
            }
        }

        return $next($request);
    }
}
