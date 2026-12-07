import { type MaybeRefOrGetter, onUnmounted, toValue, watch } from 'vue'

import { useEcho } from '@/07-shared/lib/echo'

type OrderChangedPayload = {
  id: string
  type: 'created' | 'updated'
  status: string
  payment_status: string
  frontpad_number: string | null
  frontpad_code: string | null
  total: number
  created_at: string
}

function channelName(shopId: string): string {
  return `orders.shop.${shopId}`
}

// Subscribes to the active shop's private order channel and invokes `onChange`
// on every `.order.changed` broadcast. Silently no-ops if the socket never
// connected (see 07-shared/lib/echo) — callers should pair this with a polling
// fallback (useOrdersQuery already sets refetchInterval) so the UI stays correct either way.
function useOrdersRealtime(shopId: MaybeRefOrGetter<string | null | undefined>, onChange: (payload: OrderChangedPayload) => void) {
  const { echo, isConnected } = useEcho()
  let subscribedChannel: string | null = null

  function unsubscribe(): void {
    if (subscribedChannel && echo) {
      try {
        echo.leave(subscribedChannel)
      } catch (error) {
        console.error('[order] failed to leave realtime channel', error)
      }
    }
    subscribedChannel = null
  }

  function subscribe(id: string | null | undefined): void {
    unsubscribe()
    if (!id || !echo) return

    const name = channelName(id)
    subscribedChannel = name

    try {
      echo.private(name).listen('.order.changed', (payload: OrderChangedPayload) => {
        onChange(payload)
      })
    } catch (error) {
      console.error('[order] failed to subscribe to realtime channel', error)
    }
  }

  watch(() => toValue(shopId), (id) => subscribe(id), { immediate: true })

  onUnmounted(unsubscribe)

  return { isConnected }
}

export { useOrdersRealtime, type OrderChangedPayload }
