import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetDiscountsParams, getDiscounts } from '../../api'
import { discountKeys } from './keys'

function useDiscountsQuery(params: MaybeRefOrGetter<GetDiscountsParams> = {}) {
  return useQuery({
    queryKey: computed(() => discountKeys.list(toValue(params)).queryKey),
    queryFn: () => getDiscounts(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useDiscountsQuery }
