import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getDiscount } from '../../api'
import { discountKeys } from './keys'

function useDiscountQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => discountKeys.detail(toValue(id)).queryKey),
    queryFn: () => getDiscount(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { useDiscountQuery }
