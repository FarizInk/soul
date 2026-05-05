<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ApiKeyController extends Controller
{
    public function index()
    {
        $keys = auth()->user()->apiKeys()
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($key) => [
                'id' => $key->id,
                'name' => $key->name,
                'key_prefix' => $key->key_prefix . '...' . substr($key->key, -4),
                'last_used_at' => $key->last_used_at?->diffForHumans(),
                'revoked_at' => $key->revoked_at,
                'created_at' => $key->created_at->format('d M Y'),
            ]);

        return Inertia::render('api-keys/index', [
            'apiKeys' => $keys,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $keyData = ApiKey::generateKey();

        $apiKey = auth()->user()->apiKeys()->create([
            'name' => $validated['name'],
            'key' => $keyData['hashed'],
            'key_prefix' => $keyData['prefix'],
        ]);

        return back()->with('newKey', [
            'id' => $apiKey->id,
            'name' => $apiKey->name,
            'key' => $keyData['plain'],
        ]);
    }

    public function destroy(string $id)
    {
        $apiKey = auth()->user()->apiKeys()->findOrFail($id);
        $apiKey->update(['revoked_at' => now()]);

        return back()->with('success', 'API key revoked.');
    }
}
