import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetProductsParams, getProducts } from '../../api'
import { productKeys } from './keys'

function useProductsQuery(params: MaybeRefOrGetter<GetProductsParams> = {}) {
  return useQuery({
    queryKey: computed(() => productKeys.list(toValue(params)).queryKey),
    queryFn: () => getProducts(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useProductsQuery }
