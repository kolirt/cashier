import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetCategoriesParams, getCategories } from '../../api'
import { categoryKeys } from './keys'

function useCategoriesQuery(params: MaybeRefOrGetter<GetCategoriesParams> = {}) {
  return useQuery({
    queryKey: computed(() => categoryKeys.list(toValue(params)).queryKey),
    queryFn: () => getCategories(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useCategoriesQuery }
