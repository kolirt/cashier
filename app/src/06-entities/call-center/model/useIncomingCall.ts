import { type MaybeRefOrGetter, onUnmounted, toValue, watch } from 'vue'

import { useEcho } from '@/07-shared/lib/echo'

type IncomingCallPayload = {
  phone: string
  receivedAt: string
}

function channelName(softphoneLogin: string): string {
  return `call-center.${softphoneLogin}`
}

// Subscribes to the operator's private call-center channel and invokes `onCall` on every
// `.call.incoming` broadcast. Mirrors `06-entities/order/model/useOrdersRealtime.ts` —
// graceful no-op if the socket never connected or the operator has no softphone login yet.
function useIncomingCall(softphoneLogin: MaybeRefOrGetter<string | null | undefined>, onCall: (payload: IncomingCallPayload) => void) {
  const { echo, isConnected } = useEcho()
  let subscribedChannel: string | null = null

  function unsubscribe(): void {
    if (subscribedChannel && echo) {
      try {
        echo.leave(subscribedChannel)
      } catch (error) {
        console.error('[call-center] failed to leave realtime channel', error)
      }
    }
    subscribedChannel = null
  }

  function subscribe(login: string | null | undefined): void {
    unsubscribe()
    if (!login || !echo) return

    const name = channelName(login)
    subscribedChannel = name

    try {
      echo.private(name).listen('.call.incoming', (payload: IncomingCallPayload) => {
        onCall(payload)
      })
    } catch (error) {
      console.error('[call-center] failed to subscribe to realtime channel', error)
    }
  }

  watch(() => toValue(softphoneLogin), (login) => subscribe(login), { immediate: true })

  onUnmounted(unsubscribe)

  return { isConnected }
}

export { useIncomingCall, type IncomingCallPayload }
