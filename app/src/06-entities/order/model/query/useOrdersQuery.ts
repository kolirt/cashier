import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetOrdersParams, getOrders } from '../../api'
import { orderKeys } from './keys'

// Graceful degradation: the board stays live even if the Reverb socket never
// connects — this interval is a safety-net poll, independent of the realtime
// subscription (see useOrdersRealtime), which invalidates immediately on events.
const FALLBACK_REFETCH_INTERVAL_MS = 20_000

function useOrdersQuery(params: MaybeRefOrGetter<GetOrdersParams> = {}) {
  return useQuery({
    queryKey: computed(() => orderKeys.list(toValue(params)).queryKey),
    queryFn: () => getOrders(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    refetchInterval: FALLBACK_REFETCH_INTERVAL_MS,
    meta: { requiresAuth: true }
  })
}

export { useOrdersQuery }
