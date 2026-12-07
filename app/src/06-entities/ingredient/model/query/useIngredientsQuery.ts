import { keepPreviousData } from '@tanstack/vue-query'
import { type MaybeRefOrGetter, computed, toValue } from 'vue'

import { useQuery } from '@/07-shared/lib/query'

import { type GetIngredientsParams, getIngredients } from '../../api'
import { ingredientKeys } from './keys'

function useIngredientsQuery(params: MaybeRefOrGetter<GetIngredientsParams> = {}) {
  return useQuery({
    queryKey: computed(() => ingredientKeys.list(toValue(params)).queryKey),
    queryFn: () => getIngredients(toValue(params)),
    select: (response) => response.result,
    placeholderData: keepPreviousData,
    meta: { requiresAuth: true }
  })
}

export { useIngredientsQuery }
