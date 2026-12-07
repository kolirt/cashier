import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getOrderReceipts } from '../../api'
import { orderKeys } from './keys'

function useOrderReceiptsQuery(orderId: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => orderKeys.receipts(toValue(orderId)).queryKey),
    queryFn: () => getOrderReceipts(toValue(orderId)),
    select: (response) => response.result.items,
    meta: { requiresAuth: true }
  })
}

export { useOrderReceiptsQuery }
