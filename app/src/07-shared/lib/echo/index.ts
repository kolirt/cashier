import { type Ref, ref } from 'vue'

import { createEchoClient, type ReverbEcho } from './createEchoClient'
import type { EchoConnectionStatus } from './types'

// Module-level singleton (one socket connection per app boot), mirroring the
// session/shop store pattern: setters are bare functions, consumers read refs.
let echo: ReverbEcho | null = null
let initialized = false
const connectionStatus: Ref<EchoConnectionStatus> = ref('disconnected')
const isConnected = ref(false)

function bindConnectionEvents(instance: ReverbEcho): void {
  try {
    instance.connector.onConnectionChange((status) => {
      connectionStatus.value = status === 'connected' ? 'connected' : status === 'connecting' ? 'connecting' : 'disconnected'
      isConnected.value = status === 'connected'
    })
  } catch (error) {
    // Reverb unreachable or connector API unavailable — the app stays fully
    // functional without live updates (see refetchInterval fallback on queries).
    console.error('[echo] failed to bind connection events', error)
  }
}

// Idempotent — safe to call from the app boot AND lazily from the first consumer.
function connectEcho(): ReverbEcho | null {
  if (initialized) return echo
  initialized = true

  try {
    echo = createEchoClient()
    bindConnectionEvents(echo)
  } catch (error) {
    console.error('[echo] failed to initialize Reverb connection', error)
    echo = null
  }

  return echo
}

function getEcho(): ReverbEcho | null {
  return connectEcho()
}

// Consumed by entities to subscribe to private channels; never throws.
function useEcho() {
  return { echo: getEcho(), isConnected, connectionStatus }
}

export { connectEcho, getEcho, useEcho, type EchoConnectionStatus }
