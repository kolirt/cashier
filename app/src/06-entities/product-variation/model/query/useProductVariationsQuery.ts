import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetProductVariationsParams, getProductVariations } from '../../api'
import { productVariationKeys } from './keys'

function useProductVariationsQuery(params: MaybeRefOrGetter<GetProductVariationsParams> = {}) {
  return useQuery({
    queryKey: computed(() => productVariationKeys.list(toValue(params)).queryKey),
    queryFn: () => getProductVariations(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useProductVariationsQuery }
