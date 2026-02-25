# Spotify SSE Streaming - Future Architecture

## Overview

Dokumentasi ini menjelaskan arsitektur masa depan untuk Spotify SSE (Server-Sent Events) streaming yang lebih efisien dan scalable.

---

## Current Architecture (Existing)

```
┌─────────────────────────────────────────────────────────────────┐
│                    CURRENT IMPLEMENTATION                       │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  User 1 (SSE) ──┐                                               │
│  User 2 (SSE) ───┼──► SpotifyController::stream()               │
│  User 3 (SSE) ───┘               │                               │
│                                 ▼                               │
│                         SpotifyService                          │
│                                 │                               │
│                                 ▼                               │
│                         Spotify API                             │
│                                                                  │
│  Problem:                                                        │
│  - Setiap user hit Spotify API secara independent               │
│  - 3 users = 3 API calls per polling interval                   │
│  - Tidak efisien                                                 │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

### Current Configuration

| Setting | Value | Location |
|---------|-------|----------|
| Loop interval | 1.5 detik | `SpotifyController.php:23` |
| Max duration | 210 detik (3.5 min) | `SpotifyController.php:24` |
| Token fetch | Once before loop | `SpotifyController.php:26-43` |
| API calls per user | 1 per polling interval | `SpotifyController.php:67` |

---

## Proposed Architecture (Future)

```
┌─────────────────────────────────────────────────────────────────┐
│                  FUTURE IMPLEMENTATION                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │         SpotifySyncCommand (Background Worker)           │  │
│  │                                                           │  │
│  │  - Runs ONLY when there are active SSE connections       │  │
│  │  - Syncs to Spotify API every 1 second                   │  │
│  │  - Publishes to Redis Pub/Sub                            │  │
│  │  - Auto-stops when no active connections                 │  │
│  └───────────────────────┬───────────────────────────────────┘  │
│                          │                                       │
│                          ▼                                       │
│  ┌──────────────────────────────────────────────────────────┐  │
│  │              REDIS PUB/SUB                                │  │
│  │                                                           │  │
│  │  Channel: spotify:track                                   │  │
│  │  Key (active connections): spotify:stream:active_...     │  │
│  └───────────────────────┬───────────────────────────────────┘  │
│                          │                                       │
│          ┌───────────────┼───────────────┐                     │
│          ▼               ▼               ▼                     │
│    ┌──────────┐    ┌──────────┐    ┌──────────┐               │
│    │ User 1   │    │ User 2   │    │ User 3   │               │
│    │   SSE    │    │   SSE    │    │   SSE    │               │
│    │ Subscribe│    │ Subscribe│    │ Subscribe│               │
│    └──────────┘    └──────────┘    └──────────┘               │
│                                                                  │
│  Benefits:                                                       │
│  - Only 1 Spotify API call per second (TOTAL)                  │
│  - Real-time push via Redis Pub/Sub                            │
│  - Auto-scale: active only when needed                         │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
```

---

## Feature: Auto-Start/Stop Worker

### Concept

Worker hanya aktif ketika ada minimal 1 SSE connection aktif. Tidak ada user = worker idle.

### State Machine

```
                    ┌─────────────────────────────────┐
                    │          IDLE STATE             │
                    │  SpotifySyncCommand: SLEEP      │
                    │  (No SSE connections)           │
                    └────────────┬────────────────────┘
                                 │
                    ┌────────────▼────────────────────┐
                    │  First SSE connection detected  │
                    └────────────┬────────────────────┘
                                 │
                    ┌────────────▼────────────────────┐
                    │         ACTIVE STATE            │
                    │  SpotifySyncCommand: RUNNING    │
                    │  Sync every 1 second            │
                    │  Publish to Redis               │
                    └────────────┬────────────────────┘
                                 │
                    ┌────────────▼────────────────────┐
                    │  Last SSE connection closed     │
                    └────────────┬────────────────────┘
                                 │
                    ┌────────────▼────────────────────┐
                    │     IDLE STATE (back to sleep)  │
                    └─────────────────────────────────┘
```

---

## Redis Data Structure

### Keys

| Key | Type | Purpose |
|-----|------|---------|
| `spotify:stream:active_connections` | Set | Track active SSE connection IDs |
| `spotify:stream:last_activity` | String | Timestamp of last activity |
| `spotify:track` | Channel | Pub/Sub channel for track data |

### Operations

```php
// When SSE connects
Redis::sadd('spotify:stream:active_connections', $connectionId);
Redis::set('spotify:stream:last_activity', now()->timestamp);

// When SSE disconnects
Redis::srem('spotify:stream:active_connections', $connectionId);

// Worker check (before each sync)
$activeCount = Redis::scard('spotify:stream:active_connections');
if ($activeCount > 0) {
    // Proceed with sync
}

// Publish track update
Redis::publish('spotify:track', json_encode($trackData));
```

---

## Implementation Steps

### 1. Create SpotifySyncCommand

```bash
php artisan make:command SpotifySyncCommand
```

**File:** `app/Console/Commands/SpotifySyncCommand.php`

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use App\Services\SpotifyService;

class SpotifySyncCommand extends Command
{
    protected $signature = 'spotify:sync';
    protected $description = 'Sync Spotify track data to Redis (auto-start/stop)';

    public function __construct(
        private SpotifyService $spotify
    ) {
        parent::__construct();
    }

    public function handle()
    {
        $this->info('Spotify Sync Command started');
        $this->info('Waiting for active SSE connections...');

        while (true) {
            // Check active connections
            $activeConnections = Redis::scard('spotify:stream:active_connections');

            if ($activeConnections > 0) {
                $this->info("Active connections: {$activeConnections} - Syncing...");

                try {
                    $track = $this->spotify->fetchCurrentlyPlaying($this->getAccessToken());

                    $data = [
                        'status' => $track ? 'playing' : 'idle',
                        'track' => $track,
                        'timestamp' => now()->toIso8601String(),
                    ];

                    Redis::publish('spotify:track', json_encode($data));
                } catch (\Throwable $e) {
                    $this->error("Sync failed: {$e->getMessage()}");
                }
            } else {
                $this->line('No active connections - sleeping...');
            }

            sleep(1);
        }

        return Command::SUCCESS;
    }
}
```

### 2. Update SpotifyController::stream()

**File:** `app/Http/Controllers/Api/SpotifyController.php`

```php
public function stream()
{
    $connectionId = Str::uuid()->toString();

    // Register connection
    Redis::sadd('spotify:stream:active_connections', $connectionId);
    Redis::set('spotify:stream:last_activity', now()->timestamp);

    $response = new StreamedResponse(function () use ($connectionId) {
        // Subscribe to Redis pub/sub
        $redis = Redis::connection();
        $pubSub = $redis->pubSubLoop();

        $pubSub->subscribe('spotify:track');

        // Set timeout for stream
        $startTime = time();
        $maxDuration = 210; // 3.5 minutes

        while (true) {
            // Time check
            if (time() - $startTime > $maxDuration) {
                break;
            }

            // Connection check
            if (connection_aborted()) {
                break;
            }

            // Listen for Redis messages
            foreach ($pubSub as $message) {
                if ($message->kind === 'message' && $message->channel === 'spotify:track') {
                    echo "data: {$message->payload}\n\n";
                    ob_flush();
                    flush();
                }
            }
        }

        // Cleanup on disconnect
        $pubSub->unsubscribe('spotify:track');
    });

    // Cleanup on shutdown
    register_shutdown_function(function () use ($connectionId) {
        Redis::srem('spotify:stream:active_connections', $connectionId);
    });

    $response->headers->set('Content-Type', 'text/event-stream');
    $response->headers->set('Cache-Control', 'no-cache');
    $response->headers->set('X-Accel-Buffering', 'no');

    return $response;
}
```

### 3. Deploy Command

Run as background process:

```bash
# Using supervisor (recommended)
sudo nano /etc/supervisor/conf.d/spotify-sync.conf
```

```ini
[program:spotify-sync]
command=php /path/to/your/project/artisan spotify:sync
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/log/spotify-sync.log
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start spotify-sync
```

---

## Benefits Comparison

| Metric | Current | Future |
|--------|---------|--------|
| Spotify API calls per second | N (per user) | 1 (total) |
| Database queries per stream | 1-3 | 0 |
| Real-time capability | 1.5s delay | Real-time |
| Auto-scale | ❌ | ✅ |
| Resource usage when idle | High (per user) | Zero |
| Implementation complexity | Simple | Medium |

---

## Configuration

### Settings to Add

| Setting | Default | Description |
|---------|---------|-------------|
| `spotify.sync_interval` | 1 | Worker sync interval (seconds) |
| `spotify.idle_check_interval` | 5 | Worker check interval when idle |
| `spotify.redis_channel` | `spotify:track` | Redis pub/sub channel |
| `spotify.redis_connections_key` | `spotify:stream:active_connections` | Redis key for tracking |

---

## Testing Checklist

- [ ] Worker starts when first SSE connection opens
- [ ] Worker syncs every 1 second when active
- [ ] Worker goes idle when all connections close
- [ ] SSE client receives real-time updates
- [ ] Multiple SSE clients receive same data
- [ ] Connection cleanup on disconnect
- [ ] Redis pub/sub message delivery
- [ ] Supervisor auto-restart on crash

---

## Migration Path

1. **Phase 1**: Implement Redis Pub/Sub without auto-start/stop
2. **Phase 2**: Add connection tracking
3. **Phase 3**: Implement auto-start/stop logic
4. **Phase 4**: Deploy via Supervisor
5. **Phase 5**: Monitor and optimize

---

## Notes

- Requires Redis installation and configuration
- Octane + Swoole compatible
- Can handle 500+ concurrent SSE connections
- No Spotify API rate limit issues
- Future: Add WebSocket support as alternative to SSE

---

## References

- [Laravel Redis Documentation](https://laravel.com/docs/redis)
- [Server-Sent Events MDN](https://developer.mozilla.org/en-US/docs/Web/API/Server-sent_events)
- [Laravel Octane](https://laravel.com/docs/octane)
- [Spotify Web API - Get Currently Playing Track](https://developer.spotify.com/documentation/web-api/reference/get-the-users-currently-playing-track)
