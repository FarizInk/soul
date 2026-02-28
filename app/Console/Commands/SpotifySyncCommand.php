<?php

namespace App\Console\Commands;

use App\Events\SpotifyTrackUpdated;
use App\Services\SpotifyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;

class SpotifySyncCommand extends Command
{
    protected $signature = 'spotify:sync
        {--interval=1 : Sync interval in seconds}
        {--idle-check=5 : Idle check interval in seconds}';

    protected $description = 'Sync Spotify track data to Reverb (auto-start/stop based on active connections)';

    private ?string $lastTrackId = null;
    private int $lastProgress = 0;

    public function __construct(
        private SpotifyService $spotify
    ) {
        parent::__construct();
    }

    public function handle()
    {
        $this->info('Spotify Sync Command started');
        $this->info('Waiting for active WebSocket connections...');

        $interval = (int) $this->option('interval');
        $activeConnectionsKey = 'spotify:stream:active_connections';

        while (true) {
            try {
                // Check active connections
                $activeConnections = Redis::scard($activeConnectionsKey);

                if ($activeConnections > 0) {
                    $this->syncTrack();
                } else {
                    $this->line('No active connections - waiting...');
                    $this->lastTrackId = null; // Reset last track when idle
                }
            } catch (\Throwable $e) {
                $this->error("Sync failed: {$e->getMessage()}");
            }

            sleep($interval);
        }

        return Command::SUCCESS;
    }

    private function syncTrack(): void
    {
        $token = $this->spotify->getAccessToken();

        if (!$token) {
            $this->warn('No Spotify access token available');
            return;
        }

        $track = $this->spotify->fetchCurrentlyPlaying($token);

        $data = [
            'status' => $track ? 'playing' : 'idle',
            'track' => $track,
            'timestamp' => now()->toIso8601String(),
        ];

        // Only broadcast if track changed or progress updated significantly
        $shouldBroadcast = $this->shouldBroadcast($track);

        if ($shouldBroadcast) {
            // Broadcast via Laravel Reverb (using event)
            broadcast(new SpotifyTrackUpdated($data));
            $this->info("Synced: " . ($track['name'] ?? 'Idle'));
        }
    }

    private function shouldBroadcast(?array $track): bool
    {
        // Always broadcast if transitioning between playing/idle
        if ($track === null && $this->lastTrackId !== null) {
            $this->lastTrackId = null;
            $this->lastProgress = 0;
            return true;
        }

        if ($track !== null && $this->lastTrackId === null) {
            $this->lastTrackId = $track['id'];
            $this->lastProgress = $track['progress_ms'];
            return true;
        }

        if ($track === null) {
            return false;
        }

        // Broadcast if track changed
        if ($track['id'] !== $this->lastTrackId) {
            $this->lastTrackId = $track['id'];
            $this->lastProgress = $track['progress_ms'];
            return true;
        }

        // Broadcast if progress changed significantly (every 3 seconds worth)
        $progressDiff = abs($track['progress_ms'] - $this->lastProgress);
        if ($progressDiff >= 3000) {
            $this->lastProgress = $track['progress_ms'];
            return true;
        }

        // Broadcast if playing state changed
        if ($track['is_playing'] !== Cache::get('spotify:was_playing', true)) {
            Cache::put('spotify:was_playing', $track['is_playing']);
            return true;
        }

        return false;
    }
}
