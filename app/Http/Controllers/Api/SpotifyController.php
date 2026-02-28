<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Metadata;
use App\Services\SpotifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpotifyController extends Controller
{
    public function __construct(
        private SpotifyService $spotify
    ) {}

    public function stream()
    {
        // Stream configuration
        $loopInterval = 1.5; // detik
        $maxDuration = 210; // detik (3.5 menit)

        // 1. Get spotify token dari metadata, taruh di variable
        $tokenData = $this->getSpotifyToken();

        if (!$tokenData || empty($tokenData['access_token'])) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'NO_TOKEN',
                    'message' => 'No Spotify token available',
                ],
            ], 404);
        }

        $accessToken = $tokenData['access_token'];

        // 2. Kalkulasi: jika token expired dalam maxDuration, refresh dulu
        $expiresAt = $tokenData['expires_at'] ?? null;
        if ($expiresAt && now()->parse($expiresAt)->subSeconds($maxDuration)->isPast()) {
            $newToken = $this->refreshSpotifyToken($tokenData);
            if ($newToken) {
                $accessToken = $newToken['access_token'];
            }
        }

        // 3. Buat Stream Response dengan loop (tanpa DB query di dalam)
        $response = new StreamedResponse(function () use ($accessToken, $maxDuration, $loopInterval) {
            $startTime = time();

            while (true) {
                // Stop setelah maxDuration
                if (time() - $startTime > $maxDuration) {
                    echo "data: " . json_encode(['status' => 'closed']) . "\n\n";
                    ob_flush();
                    flush();
                    break;
                }

                // Break jika client disconnect
                if (connection_aborted()) {
                    break;
                }

                // 4. Hanya hit API ke Spotify (tanpa query DB)
                try {
                    $track = $this->spotify->fetchCurrentlyPlaying($accessToken);

                    $data = [
                        'status' => $track ? 'playing' : 'idle',
                        'track' => $track,
                        'timestamp' => now()->toIso8601String(),
                    ];
                } catch (\Throwable $e) {
                    $data = [
                        'status' => 'error',
                        'error' => $e->getMessage(),
                        'timestamp' => now()->toIso8601String(),
                    ];
                }

                // Echo required SSE format
                echo "data: " . json_encode($data) . "\n\n";
                ob_flush();
                flush();

                // Poll setiap $loopInterval detik
                usleep($loopInterval * 1000000);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }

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
                'expires_at' => null,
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
        // Add expires_at timestamp
        if (isset($token['expires_in']) && $token['expires_in'] > 0) {
            $token['expires_at'] = now()->addSeconds($token['expires_in'])->toIso8601String();
        }

        Metadata::where('name', 'spotify-token')->update([
            'data' => $token,
        ]);
    }

    private function refreshSpotifyToken(array $currentToken): ?array
    {
        if (empty($currentToken['refresh_token'])) {
            return null;
        }

        $response = Http::asForm()->post('https://accounts.spotify.com/api/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $currentToken['refresh_token'],
        ]);

        if (!$response->successful()) {
            return null;
        }

        $newTokenData = [
            'access_token' => $response->json('access_token'),
            'token_type' => $response->json('token_type'),
            'expires_in' => $response->json('expires_in'),
            'refresh_token' => $currentToken['refresh_token'],
            'scope' => $response->json('scope'),
        ];

        $this->updateSpotifyToken($newTokenData);

        return $newTokenData;
    }

    private function ensureValidToken(): bool
    {
        $token = $this->getSpotifyToken();

        // Check if token exists and has refresh_token
        if (!$token || empty($token['refresh_token'])) {
            return false;
        }

        // Check if token is expired or will expire in next 60 seconds
        $expiresAt = $token['expires_at'] ?? null;
        if ($expiresAt && now()->parse($expiresAt)->subSeconds(60)->isFuture()) {
            // Token is still valid
            return true;
        }

        // Token is expired, refresh it
        try {
            $response = Http::asForm()->post('https://accounts.spotify.com/api/token', [
                'grant_type' => 'refresh_token',
                'refresh_token' => $token['refresh_token'],
            ])->throw();

            $updatedToken = [
                'access_token' => $response->json('access_token', ''),
                'token_type' => $response->json('token_type', ''),
                'expires_in' => $response->json('expires_in', 0),
                'refresh_token' => $token['refresh_token'],
                'scope' => $response->json('scope', ''),
            ];

            $this->updateSpotifyToken($updatedToken);
            return true;
        } catch (\Throwable $e) {
            // Refresh failed
            return false;
        }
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

        // Use updateSpotifyToken to set expires_at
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

    /**
     * Register WebSocket connection for Spotify track updates
     *
     * @return JsonResponse
     */
    public function registerConnection(Request $request): JsonResponse
    {
        $connectionId = Str::uuid()->toString();

        // Register connection in Redis
        Redis::sadd('spotify:stream:active_connections', $connectionId);
        Redis::set('spotify:stream:last_activity', now()->timestamp);

        return response()->json([
            'success' => true,
            'data' => [
                'connection_id' => $connectionId,
                'channel' => 'spotify.track',
                'event' => 'SpotifyTrackUpdated',
                'message' => 'Connection registered successfully',
            ],
        ]);
    }

    /**
     * Unregister WebSocket connection
     *
     * @return JsonResponse
     */
    public function unregisterConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'connection_id' => ['required', 'string'],
        ]);

        $connectionId = $validated['connection_id'];

        // Remove connection from Redis
        $removed = Redis::srem('spotify:stream:active_connections', $connectionId);

        $activeCount = Redis::scard('spotify:stream:active_connections');

        return response()->json([
            'success' => true,
            'data' => [
                'connection_id' => $connectionId,
                'was_removed' => $removed > 0,
                'active_connections' => $activeCount,
                'message' => 'Connection unregistered successfully',
            ],
        ]);
    }

    /**
     * Get WebSocket connection info for external clients
     *
     * @return JsonResponse
     */
    public function websocketInfo(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'reverb' => [
                    'host' => env('REVERB_HOST', 'localhost'),
                    'port' => env('REVERB_PORT', 8080),
                    'scheme' => env('REVERB_SCHEME', 'http'),
                    'app_key' => env('REVERB_APP_KEY'),
                ],
                'channel' => 'spotify.track',
                'event' => 'SpotifyTrackUpdated',
                'endpoints' => [
                    'register' => route('api.spotify.register-connection'),
                    'unregister' => route('api.spotify.unregister-connection'),
                ],
            ],
        ]);
    }
}
