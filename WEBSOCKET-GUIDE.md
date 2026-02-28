# Spotify WebSocket Connection Guide

Guide untuk menghubungkan aplikasi eksternal ke Spotify WebSocket stream menggunakan Laravel Reverb.

---

## Overview

Aplikasi ini menggunakan **Laravel Reverb** untuk WebSocket broadcasting. Worker background akan mensync data dari Spotify API setiap 1 detik dan broadcast ke semua klien yang terhubung.

### Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    Laravel App (Docker)                      │
│                                                              │
│  ┌──────────────────────────────────────────────────────┐  │
│  │     SpotifySyncCommand (Background Worker)           │  │
│  │  - Sync ke Spotify API setiap 1 detik                │  │
│  │  - Broadcast via Laravel Reverb                       │  │
│  └──────────────────────┬───────────────────────────────┘  │
│                         │                                    │
│                         ▼                                    │
│  ┌──────────────────────────────────────────────────────┐  │
│  │              Laravel Reverb (WebSocket)               │  │
│  │  Channel: spotify.track                               │  │
│  │  Event: SpotifyTrackUpdated                           │  │
│  └──────────────────────┬───────────────────────────────┘  │
│                         │                                    │
└─────────────────────────┼────────────────────────────────────┘
                          │
                          │ WebSocket Connection
                          │
┌─────────────────────────▼────────────────────────────────────┐
│              External Application (Your App)                 │
│  - Subscribe ke channel spotify.track                        │
│  - Listen untuk event SpotifyTrackUpdated                    │
└──────────────────────────────────────────────────────────────┘
```

---

## Server Configuration

### Development (Local)

| Setting | Value |
|---------|-------|
| Reverb Host | `localhost` |
| Reverb Port | `8080` |
| Scheme | `http` |
| App Key | `local-app-key` |
| Channel | `spotify.track` |
| Event | `SpotifyTrackUpdated` |

### Production

| Setting | Value |
|---------|-------|
| Reverb Host | `<your-domain>` |
| Reverb Port | `8080` |
| Scheme | `https` |
| App Key | `<your-production-key>` |
| Channel | `spotify.track` |
| Event | `SpotifyTrackUpdated` |

---

## API Endpoints

### 1. Get WebSocket Info

```http
GET /api/spotify/websocket/info
```

Response:
```json
{
  "success": true,
  "data": {
    "reverb": {
      "host": "localhost",
      "port": 8080,
      "scheme": "http",
      "app_key": "local-app-key"
    },
    "channel": "spotify.track",
    "event": "SpotifyTrackUpdated",
    "endpoints": {
      "register": "http://localhost:8000/api/spotify/websocket/register",
      "unregister": "http://localhost:8000/api/spotify/websocket/unregister"
    }
  }
}
```

### 2. Register Connection (Wajib)

```http
POST /api/spotify/websocket/register
```

**PENTING:** Anda harus memanggil endpoint ini SEBELUM subscribe ke WebSocket. Ini memastikan worker hanya berjalan saat ada active connections.

Response:
```json
{
  "success": true,
  "data": {
    "connection_id": "uuid-v4-here",
    "channel": "spotify.track",
    "event": "SpotifyTrackUpdated",
    "message": "Connection registered successfully"
  }
}
```

Simpan `connection_id` untuk unregister nanti.

### 3. Unregister Connection

```http
POST /api/spotify/websocket/unregister
Content-Type: application/json

{
  "connection_id": "uuid-v4-here"
}
```

Response:
```json
{
  "success": true,
  "data": {
    "connection_id": "uuid-v4-here",
    "was_removed": true,
    "active_connections": 0,
    "message": "Connection unregistered successfully"
  }
}
```

---

## WebSocket Event Data

### Event: SpotifyTrackUpdated

Format data yang diterima:

```json
{
  "status": "playing",
  "track": {
    "id": "track-id",
    "name": "Song Name",
    "artists": ["Artist 1", "Artist 2"],
    "album": "Album Name",
    "album_img": "https://image-url...",
    "album_url": "https://open.spotify.com/album/...",
    "url": "https://open.spotify.com/track/...",
    "duration_ms": 180000,
    "progress_ms": 45000,
    "is_playing": true,
    "device": {
      "id": "device-id",
      "name": "Device Name",
      "type": "Computer",
      "is_active": true,
      "volume_percent": 75
    }
  },
  "timestamp": "2026-02-26T14:30:00+00:00"
}
```

### Status Values

| Status | Description |
|--------|-------------|
| `playing` | Music sedang diputar |
| `idle` | Tidak ada music aktif (pause/stop) |

---

## Connection Examples

### JavaScript (Browser)

```javascript
// 1. Register connection dulu
const registerResponse = await fetch('http://localhost:8000/api/spotify/websocket/register', {
  method: 'POST',
});
const { data } = await registerResponse.json();
const connectionId = data.connection_id;

// 2. Connect ke WebSocket
const ws = new WebSocket('ws://localhost:8080/app/local-app-key');

ws.onopen = () => {
  console.log('Connected to WebSocket');
  
  // Subscribe ke channel
  ws.send(JSON.stringify({
    event: 'pusher:subscribe',
    data: {
      channel: 'spotify.track',
      auth: '' // Public channel, tidak perlu auth
    }
  }));
};

ws.onmessage = (event) => {
  const message = JSON.parse(event.data);
  
  if (message.event === 'SpotifyTrackUpdated') {
    const trackData = JSON.parse(message.data);
    console.log('Track updated:', trackData);
    
    if (trackData.status === 'playing') {
      console.log(`Now playing: ${trackData.track.name} by ${trackData.track.artists.join(', ')}`);
    }
  }
};

ws.onclose = () => {
  console.log('Disconnected');
};

// 3. Unregister saat disconnect
window.addEventListener('beforeunload', () => {
  fetch('http://localhost:8000/api/spotify/websocket/unregister', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ connection_id: connectionId }),
  });
});
```

### JavaScript (Node.js with ws)

```javascript
const WebSocket = require('ws');

async function connectToSpotifyWebSocket() {
  // 1. Register connection
  const registerResponse = await fetch('http://localhost:8000/api/spotify/websocket/register', {
    method: 'POST',
  });
  const { data } = await registerResponse.json();
  const connectionId = data.connection_id;

  // 2. Connect ke WebSocket
  const ws = new WebSocket('ws://localhost:8080/app/local-app-key');

  ws.on('open', () => {
    console.log('Connected to Spotify WebSocket');
    
    // Subscribe ke channel
    ws.send(JSON.stringify({
      event: 'pusher:subscribe',
      data: {
        channel: 'spotify.track',
      }
    }));
  });

  ws.on('message', (data) => {
    const message = JSON.parse(data);
    
    if (message.event === 'SpotifyTrackUpdated') {
      const trackData = JSON.parse(message.data);
      console.log('Track updated:', trackData);
      
      // Handle track update
      handleTrackUpdate(trackData);
    }
  });

  ws.on('close', () => {
    console.log('Disconnected');
    
    // Unregister
    fetch('http://localhost:8000/api/spotify/websocket/unregister', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ connection_id: connectionId }),
    });
  });

  ws.on('error', (error) => {
    console.error('WebSocket error:', error);
  });
}

function handleTrackUpdate(trackData) {
  if (trackData.status === 'playing') {
    const track = trackData.track;
    console.log(`🎵 ${track.name}`);
    console.log(`   Artist: ${track.artists.join(', ')}`);
    console.log(`   Album: ${track.album}`);
    console.log(`   Progress: ${formatTime(track.progress_ms)} / ${formatTime(track.duration_ms)}`);
  } else {
    console.log('⏸️ No music playing');
  }
}

function formatTime(ms) {
  const seconds = Math.floor(ms / 1000);
  const minutes = Math.floor(seconds / 60);
  const remainingSeconds = seconds % 60;
  return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
}

connectToSpotifyWebSocket();
```

### Python (with websockets library)

```python
import asyncio
import json
import aiohttp

async def connect_to_spotify_websocket():
    # 1. Register connection
    async with aiohttp.ClientSession() as session:
        async with session.post('http://localhost:8000/api/spotify/websocket/register') as resp:
            data = await resp.json()
            connection_id = data['data']['connection_id']
    
    # 2. Connect ke WebSocket
    uri = 'ws://localhost:8080/app/local-app-key'
    async with aiohttp.ClientSession() as session:
        async with session.ws_connect(uri) as ws:
            print('Connected to Spotify WebSocket')
            
            # Subscribe ke channel
            await ws.send_str(json.dumps({
                'event': 'pusher:subscribe',
                'data': {
                    'channel': 'spotify.track'
                }
            }))
            
            # Listen for messages
            async for msg in ws:
                if msg.type == aiohttp.WSMsgType.TEXT:
                    message = json.loads(msg.data)
                    
                    if message.get('event') == 'SpotifyTrackUpdated':
                        track_data = json.loads(message['data'])
                        handle_track_update(track_data)
                        
                elif msg.type == aiohttp.WSMsgType.ERROR:
                    print(f'WebSocket error: {ws.exception()}')
                    break
                    
            # Unregister on disconnect
            await session.post(
                'http://localhost:8000/api/spotify/websocket/unregister',
                json={'connection_id': connection_id}
            )

def handle_track_update(track_data):
    if track_data['status'] == 'playing':
        track = track_data['track']
        print(f"🎵 {track['name']}")
        print(f"   Artist: {', '.join(track['artists'])}")
        print(f"   Album: {track['album']}")
        progress = track['progress_ms'] // 1000
        duration = track['duration_ms'] // 1000
        print(f"   Progress: {progress}s / {duration}s")
    else:
        print('⏸️ No music playing')

if __name__ == '__main__':
    asyncio.run(connect_to_spotify_websocket())
```

### Go (with gorilla/websocket)

```go
package main

import (
    "bytes"
    "encoding/json"
    "fmt"
    "log"
    "net/http"

    "github.com/gorilla/websocket"
)

type RegisterResponse struct {
    Success bool `json:"success"`
    Data struct {
        ConnectionID string `json:"connection_id"`
        Channel      string `json:"channel"`
        Event        string `json:"event"`
    } `json:"data"`
}

type WebSocketMessage struct {
    Event string `json:"event"`
    Data  string `json:"data"`
}

type TrackData struct {
    Status string `json:"status"`
    Track  struct {
        Name     string   `json:"name"`
        Artists  []string `json:"artists"`
        Album    string   `json:"album"`
        Progress int      `json:"progress_ms"`
        Duration int      `json:"duration_ms"`
    } `json:"track"`
}

func main() {
    // 1. Register connection
    registerResp, err := http.Post("http://localhost:8000/api/spotify/websocket/register", "application/json", bytes.NewBuffer(nil))
    if err != nil {
        log.Fatal(err)
    }
    defer registerResp.Body.Close()

    var regData RegisterResponse
    json.NewDecoder(registerResp.Body).Decode(&regData)
    connectionID := regData.Data.ConnectionID

    // 2. Connect ke WebSocket
    wsURL := "ws://localhost:8080/app/local-app-key"
    conn, _, err := websocket.DefaultDialer.Dial(wsURL, nil)
    if err != nil {
        log.Fatal(err)
    }
    defer conn.Close()

    fmt.Println("Connected to Spotify WebSocket")

    // Subscribe ke channel
    subscribeMsg := map[string]interface{}{
        "event": "pusher:subscribe",
        "data": map[string]string{
            "channel": "spotify.track",
        },
    }
    conn.WriteJSON(subscribeMsg)

    // Listen for messages
    for {
        var msg WebSocketMessage
        err := conn.ReadJSON(&msg)
        if err != nil {
            log.Println("Read error:", err)
            break
        }

        if msg.Event == "SpotifyTrackUpdated" {
            var trackData TrackData
            json.Unmarshal([]byte(msg.Data), &trackData)
            handleTrackUpdate(trackData)
        }
    }

    // Unregister on disconnect
    unregisterData := map[string]string{"connection_id": connectionID}
    json.Unmarshal([]byte(jsonData), &unregisterData)
    http.Post("http://localhost:8000/api/spotify/websocket/unregister", "application/json", bytes.NewBuffer(jsonData))
}

func handleTrackUpdate(data TrackData) {
    if data.Status == "playing" {
        fmt.Printf("🎵 %s\n", data.Track.Name)
        fmt.Printf("   Artist: %s\n", strings.Join(data.Track.Artists, ", "))
        fmt.Printf("   Album: %s\n", data.Track.Album)
    } else {
        fmt.Println("⏸️ No music playing")
    }
}
```

---

## Testing the Connection

### Quick Test with wscat

```bash
# Install wscat
npm install -g wscat

# 1. Register connection
curl -X POST http://localhost:8000/api/spotify/websocket/register

# 2. Connect to WebSocket
wscat -c ws://localhost:8080/app/local-app-key

# 3. Send subscribe message
> {"event":"pusher:subscribe","data":{"channel":"spotify.track"}}

# 4. Listen for events
< {"event":"SpotifyTrackUpdated","data":"{\"status\":\"playing\",\"track\":{...}}"}
```

---

## Production Deployment Notes

### Environment Variables

Set di `.env` production:

```env
# Reverb Configuration
REVERB_APP_ID=your-production-app-id
REVERB_APP_KEY=your-production-app-key
REVERB_APP_SECRET=your-production-app-secret
REVERB_HOST=0.0.0.0
REVERB_PORT=8080
REVERB_SCHEME=https

# Redis
REDIS_HOST=redis
REDIS_PORT=6379
CACHE_DRIVER=redis
BROADCAST_CONNECTION=reverb
```

### Docker Compose Production

```bash
# Build dan start production containers
docker-compose -f docker-compose.prod.yml up -d --build

# Cek logs
docker-compose -f docker-compose.prod.yml logs -f reverb
docker-compose -f docker-compose.prod.yml logs -f app
```

### Nginx Reverse Proxy (Recommended)

```nginx
# WebSocket upgrade for Reverb
location /reverb {
    proxy_pass http://localhost:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
    proxy_cache_bypass $http_upgrade;
}
```

---

## Troubleshooting

### Worker tidak sync data

1. Cek apakah ada koneksi aktif di Redis:
```bash
./mayo artisan tinker
>>> Redis::scard('spotify:stream:active_connections')
```

2. Jika 0, berarti tidak ada koneksi terdaftar. Pastikan memanggil `/api/spotify/websocket/register` sebelum subscribe.

### WebSocket disconnect terus

- Cek firewall settings
- Pastikan Reverb server running: `./mayo logs reverb`
- Verifikasi port 8080 accessible

### Event tidak diterima

- Pastikan subscribe ke channel yang benar: `spotify.track`
- Cek event name: `SpotifyTrackUpdated` (case-sensitive)

---

## Migration dari SSE ke WebSocket

### Perbedaan Utama

| SSE (Lama) | WebSocket (Baru) |
|------------|------------------|
| HTTP polling | Persistent connection |
| 1.5s delay | Real-time (<100ms) |
| Per user API call | Single API call untuk semua |
| Server push only | Bidirectional (though not needed) |

### Perubahan Endpoint

| Lama | Baru |
|-----|------|
| `GET /api/spotify/stream` | WebSocket + `/api/spotify/websocket/register` |

---

## Support

Untuk pertanyaan atau issue, hubungi development team.
