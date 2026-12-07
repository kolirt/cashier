import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetPromotionsParams, getPromotions } from '../../api'
import { promotionKeys } from './keys'

function usePromotionsQuery(params: MaybeRefOrGetter<GetPromotionsParams> = {}) {
  return useQuery({
    queryKey: computed(() => promotionKeys.list(toValue(params)).queryKey),
    queryFn: () => getPromotions(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { usePromotionsQuery }
