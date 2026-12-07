import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getProduct } from '../../api'
import { productKeys } from './keys'

function useProductQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => productKeys.detail(toValue(id)).queryKey),
    queryFn: () => getProduct(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useProductQuery }
