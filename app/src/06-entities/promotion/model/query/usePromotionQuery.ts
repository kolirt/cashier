import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { getPromotion } from '../../api'
import { promotionKeys } from './keys'

function usePromotionQuery(id: MaybeRefOrGetter<string>) {
  return useQuery({
    queryKey: computed(() => promotionKeys.detail(toValue(id)).queryKey),
    queryFn: () => getPromotion(toValue(id)),
    select: (response) => response.result,
    meta: { requiresAuth: true }
  })
}

export { usePromotionQuery }
