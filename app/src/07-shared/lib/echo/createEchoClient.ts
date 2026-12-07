import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

import { useHttpRequest } from '@/07-shared/lib/http-request'

type ReverbEcho = Echo<'reverb'>

// Laravel Echo's pusher broadcaster expects a global Pusher constructor. The
// package's main type entry doesn't ship the `Window.Pusher` augmentation, so
// this is cast rather than relying on ambient typings.
;(window as unknown as { Pusher: typeof Pusher }).Pusher = Pusher

const API_URL = import.meta.env.VITE_API_URL ?? ''

// Private-channel authorization: reuse the shared http-request wrapper so the
// call carries the Sanctum session cookie + CSRF header like every other mutation.
function authorizer(channel: { name: string }) {
  return {
    authorize(socketId: string, callback: (error: Error | null, data: { auth: string; channel_data?: string } | null) => void) {
      const { post } = useHttpRequest()
      post<{ auth: string; channel_data?: string }>(
        '/broadcasting/auth',
        { socket_id: socketId, channel_name: channel.name },
        { asJson: true }
      )
        .then((data) => callback(null, data))
        .catch((error: unknown) => callback(error instanceof Error ? error : new Error('Channel authorization failed'), null))
    }
  }
}

function createEchoClient(): ReverbEcho {
  return new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY ?? '',
    wsHost: import.meta.env.VITE_REVERB_HOST ?? 'localhost',
    wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
    wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
    forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
    enabledTransports: ['ws', 'wss'],
    authEndpoint: `${API_URL}/broadcasting/auth`,
    auth: { headers: {} },
    authorizer
  })
}

export { createEchoClient, type ReverbEcho }
