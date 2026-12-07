import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getKitchen } from '../../api'
import { kitchenKeys } from './keys'

function useKitchenQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => kitchenKeys.detail(toValue(id)).queryKey),
    queryFn: () => getKitchen(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useKitchenQuery }
