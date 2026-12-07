import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getShop } from '../../api'
import { shopKeys } from './keys'

function useShopQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => shopKeys.detail(toValue(id)).queryKey),
    queryFn: () => getShop(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useShopQuery }
