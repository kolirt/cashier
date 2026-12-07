import { connectEcho } from '@/07-shared/lib/echo'

// Register the Reverb/Echo singleton once at boot. Connection failures are
// swallowed inside connectEcho() itself — the app stays fully usable without
// live updates (list pages fall back to polling, see refetchInterval).
export function initEcho(): void {
  connectEcho()
}
