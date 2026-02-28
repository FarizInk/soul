import { ref, onMounted, onUnmounted } from 'vue'

interface TrackData {
  id: string
  name: string
  artists: string[]
  album: string
  album_img: string | null
  album_url: string | null
  url: string | null
  duration_ms: number
  progress_ms: number
  is_playing: boolean
  device: {
    id: string
    name: string
    type: string
    is_active: boolean
    volume_percent: number
  }
}

interface SpotifyData {
  status: 'playing' | 'idle'
  track: TrackData | null
  timestamp: string
}

export function useSpotifyWebSocket() {
  const currentTrack = ref<SpotifyData | null>(null)
  const isConnected = ref(false)
  const isConnecting = ref(false)
  const error = ref<string | null>(null)
  const connectionId = ref<string | null>(null)

  let ws: WebSocket | null = null
  let reconnectTimer: ReturnType<typeof setTimeout> | null = null
  let heartbeatTimer: ReturnType<typeof setInterval> | null = null

  const formatTime = (ms: number): string => {
    const seconds = Math.floor(ms / 1000)
    const minutes = Math.floor(seconds / 60)
    const remainingSeconds = seconds % 60
    return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`
  }

  const formatProgress = (current: number, total: number): number => {
    if (total === 0) return 0
    return (current / total) * 100
  }

  const registerConnection = async () => {
    try {
      const response = await fetch('/api/spotify/websocket/register', { method: 'POST' })
      const data = await response.json()
      if (data.success) {
        connectionId.value = data.data.connection_id
        return true
      }
    } catch (e) {
      console.error('Failed to register:', e)
    }
    return false
  }

  const unregisterConnection = async () => {
    if (!connectionId.value) return

    try {
      await fetch('/api/spotify/websocket/unregister', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ connection_id: connectionId.value }),
      })
    } catch (e) {
      console.error('Failed to unregister:', e)
    }
    connectionId.value = null
  }

  const connect = async () => {
    if (isConnecting.value || isConnected.value) return

    isConnecting.value = true
    error.value = null

    // Register dulu
    const registered = await registerConnection()
    if (!registered) {
      error.value = 'Failed to register connection'
      isConnecting.value = false
      return
    }

    // Get WebSocket info
    let wsUrl = 'ws://localhost:8080/app/local-app-key'

    // Jika di production dengan HTTPS
    if (window.location.protocol === 'https:') {
      wsUrl = `wss://${window.location.host}/reverb/app/local-app-key`
    }

    try {
      ws = new WebSocket(wsUrl)

      ws.onopen = () => {
        isConnected.value = true
        isConnecting.value = false
        console.log('WebSocket connected')

        // Subscribe ke channel
        ws?.send(JSON.stringify({
          event: 'pusher:subscribe',
          data: { channel: 'spotify.track' }
        }))

        // Heartbeat untuk keep connection
        heartbeatTimer = setInterval(() => {
          if (ws?.readyState === WebSocket.OPEN) {
            ws.send(JSON.stringify({ event: 'pusher:ping', data: {} }))
          }
        }, 30000)
      }

      ws.onmessage = (event) => {
        try {
          const message = JSON.parse(event.data)

          if (message.event === 'SpotifyTrackUpdated') {
            const data = JSON.parse(message.data)
            currentTrack.value = data
          } else if (message.event === 'pusher_internal:subscription_succeeded') {
            console.log('Subscribed to spotify.track')
          }
        } catch (e) {
          console.error('Failed to parse message:', e)
        }
      }

      ws.onerror = (event) => {
        console.error('WebSocket error:', event)
        error.value = 'Connection error'
      }

      ws.onclose = () => {
        isConnected.value = false
        isConnecting.value = false
        console.log('WebSocket closed')

        // Cleanup timers
        if (heartbeatTimer) {
          clearInterval(heartbeatTimer)
          heartbeatTimer = null
        }

        // Auto reconnect setelah 5 detik
        reconnectTimer = setTimeout(() => {
          console.log('Reconnecting...')
          connect()
        }, 5000)
      }
    } catch (e) {
      error.value = 'Failed to connect'
      isConnecting.value = false
    }
  }

  const disconnect = () => {
    if (reconnectTimer) {
      clearTimeout(reconnectTimer)
      reconnectTimer = null
    }

    if (heartbeatTimer) {
      clearInterval(heartbeatTimer)
      heartbeatTimer = null
    }

    if (ws) {
      ws.close()
      ws = null
    }

    isConnected.value = false
    isConnecting.value = false

    // Unregister dari server
    unregisterConnection()
  }

  onMounted(() => {
    connect()
  })

  onUnmounted(() => {
    disconnect()
  })

  return {
    currentTrack,
    isConnected,
    isConnecting,
    error,
    formatTime,
    formatProgress,
  }
}
