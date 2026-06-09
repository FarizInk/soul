<?php

namespace App\Http\Controllers;

use App\Models\Metadata;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class SpotifyController extends Controller
{
    private function getSpotifyToken(): ?array
    {
        $metadata = Metadata::where('name', 'spotify-token')->first();

        if (! $metadata) {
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

    public function __invoke(Request $request): InertiaResponse
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_admin) {
            abort(403, 'Access denied. Admin privileges required.');
        }

        $scopes = config('services.spotify.scopes', []);
        $scopes = is_array($scopes) ? $scopes : explode(',', $scopes);

        $spotifyToken = $this->getSpotifyToken();
        $isConnected = ! empty($spotifyToken['access_token']);

        return Inertia::render('Spotify', [
            'scopes' => $scopes,
            'spotify' => [
                'connected' => $isConnected,
                'token_type' => $spotifyToken['token_type'] ?? null,
                'scope' => $spotifyToken['scope'] ?? null,
                'updated_at' => Metadata::where('name', 'spotify-token')->value('updated_at'),
            ],
        ]);
    }

    public function generate(Request $request): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->is_admin) {
            return back()->withErrors(['scopes' => 'Admin privileges required']);
        }

        $validated = $request->validate([
            'scopes' => ['array'],
        ]);

        $state = bin2hex(random_bytes(16));

        $scopes = $validated['scopes'] ?? config('services.spotify.scopes', []);
        if (! is_array($scopes)) {
            $scopes = explode(',', $scopes);
        }
        $scopeString = implode(' ', $scopes);

        $clientId = config('services.spotify.client_id');
        $redirectUri = config('services.spotify.redirect_uri');

        $authorizeUrl = 'https://accounts.spotify.com/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $clientId,
            'scope' => $scopeString,
            'state' => $state,
            'redirect_uri' => $redirectUri,
        ]);

        // Use Inertia's external redirect via X-Inertia-Location header
        return response('', 409)->header('X-Inertia-Location', $authorizeUrl);
    }

    public function callback(Request $request): RedirectResponse
    {
        $code = $request->query('code');
        $error = $request->query('error');

        if ($error) {
            return redirect()->route('spotify')->with('error', "OAuth error: {$error}");
        }

        if (! $code) {
            return redirect()->route('spotify')->with('error', 'Authorization code is required');
        }

        $clientId = config('services.spotify.client_id');
        $clientSecret = config('services.spotify.client_secret');
        $redirectUri = config('services.spotify.redirect_uri');

        $response = Http::asForm()->post('https://accounts.spotify.com/api/token', [
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ]);

        if (! $response->successful()) {
            return redirect()->route('spotify')->with('error', 'Failed to exchange code for token');
        }

        $tokenData = [
            'access_token' => $response->json('access_token', ''),
            'token_type' => $response->json('token_type', ''),
            'expires_in' => $response->json('expires_in', 0),
            'refresh_token' => $response->json('refresh_token', ''),
            'scope' => $response->json('scope', ''),
            'expires_at' => now()->addSeconds($response->json('expires_in', 3600)),
        ];

        $this->updateSpotifyToken($tokenData);

        return redirect()->route('spotify')->with('success', 'Spotify connected successfully!');
    }
}
