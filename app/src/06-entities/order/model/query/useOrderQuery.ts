import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getOrder } from '../../api'
import { orderKeys } from './keys'

function useOrderQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => orderKeys.detail(toValue(id)).queryKey),
    queryFn: () => getOrder(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useOrderQuery }
