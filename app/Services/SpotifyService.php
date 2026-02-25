<?php

namespace App\Services;

use App\Models\Metadata;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class SpotifyService
{
    private string $clientId;
    private string $clientSecret;
    private string $baseUrl = 'https://api.spotify.com/v1';

    public function __construct()
    {
        $this->clientId = config('services.spotify.client_id');
        $this->clientSecret = config('services.spotify.client_secret');
    }

    public function fetchCurrentlyPlaying(string $accessToken): ?array
    {
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get($this->baseUrl . '/me/player');

        if ($response->status() === 204) {
            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        return $this->formatTrackData($response->json());
    }

    public function getCurrentlyPlaying(): ?array
    {
        $token = $this->getAccessToken();

        if (!$token) {
            return null;
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->get($this->baseUrl . '/me/player');

        if ($response->status() === 204) {
            return null;
        }

        if (!$response->successful()) {
            return null;
        }

        return $this->formatTrackData($response->json());
    }

    public function getAccessToken(): ?string
    {
        $token = $this->getSpotifyToken();

        if (!$token || empty($token['access_token'])) {
            return null;
        }

        // Check if token needs refresh (expires_in is usually 3600 seconds)
        $expiresAt = $token['expires_at'] ?? null;
        if ($expiresAt && now()->gt($expiresAt)) {
            $newToken = $this->refreshAccessToken();
            return $newToken['access_token'] ?? null;
        }

        return $token['access_token'];
    }

    private function getSpotifyToken(): ?array
    {
        $metadata = Metadata::where('name', 'spotify-token')->first();

        if (!$metadata) {
            return null;
        }

        return $metadata->data;
    }

    private function refreshAccessToken(): ?array
    {
        $token = $this->getSpotifyToken();

        if (!$token || empty($token['refresh_token'])) {
            return null;
        }

        $response = Http::asForm()->post('https://accounts.spotify.com/api/token', [
            'grant_type' => 'refresh_token',
            'refresh_token' => $token['refresh_token'],
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        if (!$response->successful()) {
            return null;
        }

        $newTokenData = [
            'access_token' => $response->json('access_token'),
            'token_type' => $response->json('token_type'),
            'expires_in' => $response->json('expires_in'),
            'refresh_token' => $token['refresh_token'], // Keep the existing refresh token
            'scope' => $response->json('scope'),
            'expires_at' => now()->addSeconds($response->json('expires_in', 3600)),
        ];

        // Update in database
        Metadata::where('name', 'spotify-token')->update([
            'data' => $newTokenData,
        ]);

        return $newTokenData;
    }

    private function formatTrackData(array $data): array
    {
        $item = $data['item'];

        return [
            'id' => $item['id'],
            'name' => $item['name'],
            'artists' => array_map(fn($a) => $a['name'], $item['artists']),
            'album' => $item['album']['name'],
            'album_img' => $item['album']['images'][0]['url'] ?? null,
            'album_url' => $item['album']['external_urls']['spotify'] ?? null,
            'url' => $item['external_urls']['spotify'] ?? null,
            'duration_ms' => $item['duration_ms'],
            'progress_ms' => $data['progress_ms'] ?? 0,
            'is_playing' => $data['is_playing'] ?? false,
            'device' => [
                'id' => $data['device']['id'] ?? '',
                'name' => $data['device']['name'] ?? '',
                'type' => $data['device']['type'] ?? '',
                'is_active' => $data['device']['is_active'] ?? false,
                'volume_percent' => $data['device']['volume_percent'] ?? 0,
            ]
        ];
    }
}
