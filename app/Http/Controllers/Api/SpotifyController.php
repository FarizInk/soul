<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Metadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class SpotifyController extends Controller
{
    private function getSpotifyToken(): ?array
    {
        $metadata = Metadata::where('name', 'spotify-token')->first();

        if (!$metadata) {
            $dummyToken = [
                'access_token' => '',
                'token_type' => '',
                'expires_in' => 0,
                'refresh_token' => '',
                'scope' => '',
            ];

            Metadata::create([
                'name' => 'spotify-token',
                'data' => $dummyToken,
            ]);

            return $dummyToken;
        }

        return $metadata->data;
    }

    private function updateSpotifyToken(array $token): void
    {
        Metadata::where('name', 'spotify-token')->update([
            'data' => $token,
        ]);
    }

    public function scopes(): JsonResponse
    {
        $scopes = config('services.spotify.scopes', []);
        $scopes = is_array($scopes) ? $scopes : explode(',', $scopes);

        return response()->json([
            'success' => true,
            'data' => $scopes,
        ]);
    }

    public function token(): JsonResponse
    {
        $token = $this->getSpotifyToken();

        return response()->json([
            'success' => true,
            'data' => $token,
        ]);
    }

    public function generate(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (!$user || !$user->is_admin) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Admin privileges required',
                ],
            ], 403);
        }

        $validated = $request->validate([
            'scopes' => ['array'],
        ]);

        $state = bin2hex(random_bytes(16));

        $scopes = $validated['scopes'] ?? config('services.spotify.scopes', []);
        if (!is_array($scopes)) {
            $scopes = explode(',', $scopes);
        }
        $scopeString = implode(' ', $scopes);

        $clientId = config('services.spotify.client_id');
        $redirectUri = config('services.spotify.redirect_uri');

        $authorizeUrl = 'https://accounts.spotify.com/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'scope' => $scopeString,
            'state' => $state,
            'redirect_uri' => $redirectUri,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'authorize_url' => $authorizeUrl,
                'state' => $state,
            ],
        ]);
    }

    public function callback(Request $request): JsonResponse
    {
        $code = $request->query('code');
        $error = $request->query('error');

        if ($error) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'OAUTH_ERROR',
                    'message' => $error,
                ],
            ], 400);
        }

        if (!$code) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_CODE',
                    'message' => 'Authorization code is required',
                ],
            ], 400);
        }

        $clientId = config('services.spotify.client_id');
        $clientSecret = config('services.spotify.client_secret');
        $redirectUri = config('services.spotify.redirect_uri');

        $response = Http::asForm()->post('https://accounts.spotify.com/api/token', [
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ])->throw();

        $tokenData = [
            'access_token' => $response->json('access_token', ''),
            'token_type' => $response->json('token_type', ''),
            'expires_in' => $response->json('expires_in', 0),
            'refresh_token' => $response->json('refresh_token', ''),
            'scope' => $response->json('scope', ''),
        ];

        $this->updateSpotifyToken($tokenData);

        return response()->json([
            'success' => true,
            'data' => [
                'message' => 'Token stored successfully',
                'redirect' => '/api/spotify/token',
            ],
        ]);
    }

    public function refresh(): JsonResponse
    {
        $existingToken = $this->getSpotifyToken();

        if (!$existingToken || empty($existingToken['refresh_token'])) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'NO_REFRESH_TOKEN',
                    'message' => 'No refresh token available',
                ],
            ], 404);
        }

        $response = Http::asForm()->post('https://accounts.spotify.com/api/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $existingToken['refresh_token'],
        ])->throw();

        $updatedToken = [
            'access_token' => $response->json('access_token', ''),
            'token_type' => $response->json('token_type', ''),
            'expires_in' => $response->json('expires_in', 0),
            'refresh_token' => $existingToken['refresh_token'],
            'scope' => $response->json('scope', ''),
        ];

        $this->updateSpotifyToken($updatedToken);

        return response()->json([
            'success' => true,
            'data' => $updatedToken,
        ]);
    }

    public function profile(): JsonResponse
    {
        $token = $this->getSpotifyToken();

        if (!$token || empty($token['access_token'])) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'NO_TOKEN',
                    'message' => 'No access token available',
                ],
            ], 404);
        }

        $response = Http::withToken($token['access_token'])
            ->accept('application/json')
            ->get('https://api.spotify.com/v1/me');

        if (!$response->successful()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'SPOTIFY_API_ERROR',
                    'message' => 'Failed to fetch profile',
                ],
            ], $response->status());
        }

        return response()->json([
            'success' => true,
            'data' => $response->json(),
        ]);
    }
}
