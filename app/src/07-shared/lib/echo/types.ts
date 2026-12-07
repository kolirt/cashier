// Connection status surfaced to consumers — a simplified subset of Echo's
// `ConnectionStatus` so the rest of the app doesn't need to know pusher-js internals.
type EchoConnectionStatus = 'connecting' | 'connected' | 'disconnected'

export type { EchoConnectionStatus }
